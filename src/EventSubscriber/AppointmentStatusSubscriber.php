<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\EventSubscriber;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentStatusLog;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use Manuxi\SuluAppointmentBundle\Exception\SubAppointmentCollisionException;
use Manuxi\SuluAppointmentBundle\Repository\SubAppointmentCollisionRepositoryInterface;
use Symfony\Bundle\SecurityBundle\Security;

class AppointmentStatusSubscriber
{
    private const CASCADE_MAP = [
        'completed' => SubAppointment::STATUS_COMPLETED,
        'cancelled' => SubAppointment::STATUS_CANCELLED,
        'did_not_show' => SubAppointment::STATUS_CANCELLED,
        'scheduled' => SubAppointment::STATUS_SCHEDULED,
        'arrived' => SubAppointment::STATUS_WAITING,
    ];

    private array $logsToPersist = [];
    private array $parentsToRecalculate = [];
    /** @var array<string, array{appointment: Appointment, newStatus: string}> */
    private array $parentsToCascade = [];
    private bool $cascading = false;
    /**
     * Appointment rows whose status was set by recalculateStatus(). Such a
     * change is no user action: it neither cascades to the sub-appointments
     * nor triggers the collision check.
     *
     * @var \WeakMap<AppointmentDimensionContent, true>
     */
    private \WeakMap $recalculatedContents;
    /**
     * Sub-appointments whose status was set by cascadeStatusToSubs(). The
     * cascade already logged the change, and the parent's status is where it
     * came from, so the nested flush neither logs it again nor recalculates.
     *
     * @var \WeakMap<SubAppointment, true>
     */
    private \WeakMap $cascadedSubs;

    public function __construct(
        private readonly Security $security
    ) {
        $this->recalculatedContents = new \WeakMap();
        $this->cascadedSubs = new \WeakMap();
    }

    /**
     * Drops everything queued for a flush that never happened, e.g. between
     * messages of a worker. Called through the service tag
     * { name: kernel.reset, method: reset } (no ResetInterface, so the
     * bundle needs no symfony/service-contracts of its own).
     */
    public function reset(): void
    {
        $this->logsToPersist = [];
        $this->parentsToRecalculate = [];
        $this->parentsToCascade = [];
        $this->cascading = false;
        $this->recalculatedContents = new \WeakMap();
        $this->cascadedSubs = new \WeakMap();
    }

    public function prePersist(PrePersistEventArgs $args): void
    {
        $entity = $args->getObject();

        if ($entity instanceof AppointmentDimensionContent && $entity->getResource()) {
            if ($entity->getStatus()) {
                $log = $this->createLogFromDimensionContent($entity, 'created');
                if ($log) {
                    $this->logsToPersist[] = $log;
                }
            }
        } elseif ($entity instanceof SubAppointment) {
            $log = $this->createLogFromSubAppointment($entity, 'created');
            if ($log) {
                $this->logsToPersist[] = $log;
                if (!$this->cascading) {
                    $this->parentsToRecalculate[$entity->getAppointment()->getId()] = $entity->getAppointment();
                }
            }
        }
    }

    /**
     * Before anything is written (onFlush runs ahead of the transaction):
     * an appointment set back to "scheduled" by a user brings its cancelled
     * sub-appointments back (see cascadeStatusToSubs), so their slots must
     * still be free. Checked once per appointment and flush, however many
     * of its rows (draft, live) change.
     *
     * @throws SubAppointmentCollisionException
     */
    public function onFlush(OnFlushEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $unitOfWork = $em->getUnitOfWork();

        /** @var array<string, array{Appointment, ?string}> $toCheck */
        $toCheck = [];

        foreach ($unitOfWork->getScheduledEntityUpdates() as $entity) {
            if (!$entity instanceof AppointmentDimensionContent
                || !$entity->getResource()
                || isset($this->recalculatedContents[$entity])
            ) {
                continue;
            }

            $changeSet = $unitOfWork->getEntityChangeSet($entity);
            if (!isset($changeSet['status']) || $changeSet['status'][1] !== 'scheduled') {
                continue;
            }

            $appointment = $entity->getResource();
            $toCheck[$appointment->getId()] ??= [$appointment, $entity->getLocale()];
        }

        foreach ($toCheck as [$appointment, $locale]) {
            $this->assertSubAppointmentsCanBeRescheduled($appointment, $em, $locale);
        }
    }

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();

        if ($entity instanceof AppointmentDimensionContent && $entity->getResource()) {
            if ($args->hasChangedField('status')) {
                $oldStatus = $args->getOldValue('status') ?? 'unknown';
                $newStatus = $args->getNewValue('status') ?? 'unknown';

                $recalculated = isset($this->recalculatedContents[$entity]);
                unset($this->recalculatedContents[$entity]);

                $log = $this->createLogFromDimensionContent($entity, (string) $oldStatus);
                if ($log) {
                    $this->logsToPersist[] = $log;
                }

                if (!$this->cascading && !$recalculated && isset(self::CASCADE_MAP[$newStatus])) {
                    $appointment = $entity->getResource();
                    $this->parentsToCascade[$appointment->getId()] = [
                        'appointment' => $appointment,
                        'newStatus' => (string) $newStatus,
                    ];
                }
            }
        } elseif ($entity instanceof SubAppointment) {
            if (isset($this->cascadedSubs[$entity])) {
                unset($this->cascadedSubs[$entity]);

                return;
            }

            if ($args->hasChangedField('status')) {
                $oldStatus = $args->getOldValue('status') ?? 'unknown';
                $log = $this->createLogFromSubAppointment($entity, (string) $oldStatus);
                if ($log) {
                    $this->logsToPersist[] = $log;
                    if (!$this->cascading) {
                        $this->parentsToRecalculate[$entity->getAppointment()->getId()] = $entity->getAppointment();
                    }
                }
            }
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if (empty($this->logsToPersist) && empty($this->parentsToRecalculate) && empty($this->parentsToCascade)) {
            return;
        }

        $em = $args->getObjectManager();
        $needsFlush = false;

        if (!empty($this->logsToPersist)) {
            foreach ($this->logsToPersist as $log) {
                $em->persist($log);
            }
            $this->logsToPersist = [];
            $needsFlush = true;
        }

        if (!empty($this->parentsToCascade)) {
            $cascades = $this->parentsToCascade;
            $this->parentsToCascade = [];
            $this->cascading = true;

            foreach ($cascades as $entry) {
                $changed = $this->cascadeStatusToSubs($entry['appointment'], $entry['newStatus']);
                if ($changed) {
                    $needsFlush = true;
                }
            }

            $this->cascading = false;
        }

        if (!empty($this->parentsToRecalculate)) {
            foreach ($this->parentsToRecalculate as $appointment) {
                $items = $appointment->getDimensionContents();
                if (!$items || $items->isEmpty()) {
                    continue;
                }

                $dimensionContent = $items->first();
                if ($dimensionContent instanceof AppointmentDimensionContent) {
                    $oldStatus = $dimensionContent->getStatus();
                    $appointment->recalculateStatus();

                    if ($dimensionContent->getStatus() !== $oldStatus) {
                        $this->recalculatedContents[$dimensionContent] = true;
                        $em->persist($dimensionContent);
                        $needsFlush = true;
                    }
                }
            }
            $this->parentsToRecalculate = [];
        }

        if ($needsFlush) {
            $em->flush();
        }
    }

    private function cascadeStatusToSubs(Appointment $appointment, string $parentStatus): bool
    {
        $targetSubStatus = self::CASCADE_MAP[$parentStatus] ?? null;
        if (!$targetSubStatus) {
            return false;
        }

        $changed = false;
        $user = $this->security->getUser();
        $userId = $user && method_exists($user, 'getId') ? $user->getId() : null;
        $userName = $user && method_exists($user, 'getUserIdentifier') ? $user->getUserIdentifier() : 'system';

        foreach ($appointment->getSubAppointments() as $sub) {
            $oldSubStatus = $sub->getStatus();

            if ($oldSubStatus === $targetSubStatus) {
                continue;
            }

            if ($parentStatus === 'arrived' && $oldSubStatus !== SubAppointment::STATUS_SCHEDULED) {
                continue;
            }

            // A cancelled sub-appointment does not occupy its slot; completing
            // the appointment must not make it occupy again unchecked.
            if ($parentStatus === 'completed' && $oldSubStatus === SubAppointment::STATUS_CANCELLED) {
                continue;
            }

            $sub->setStatus($targetSubStatus);
            $this->cascadedSubs[$sub] = true;
            $changed = true;

            $this->logsToPersist[] = new AppointmentStatusLog(
                $appointment,
                $oldSubStatus,
                $targetSubStatus,
                $sub,
                $userId,
                $userName
            );
        }

        return $changed;
    }

    /**
     * Going back to "scheduled" brings every cancelled sub-appointment back
     * (see cascadeStatusToSubs). Each of them must still find its slot free,
     * with the same check that applies when a sub-appointment is created or
     * changed, and must not overlap another one that comes back with it.
     *
     * @throws SubAppointmentCollisionException
     */
    private function assertSubAppointmentsCanBeRescheduled(
        Appointment $appointment,
        EntityManagerInterface $em,
        ?string $locale
    ): void {
        $repository = $em->getRepository(SubAppointment::class);
        if (!$repository instanceof SubAppointmentCollisionRepositoryInterface) {
            throw new \LogicException(sprintf(
                'The repository of "%s" must implement "%s" to check collisions.',
                SubAppointment::class,
                SubAppointmentCollisionRepositoryInterface::class
            ));
        }

        /** @var SubAppointment[] $reactivated */
        $reactivated = [];

        foreach ($appointment->getSubAppointments() as $sub) {
            $start = $sub->getStart();
            $end = $sub->getEnd();
            $resourceId = $sub->getResourceId();

            if ($sub->getStatus() !== SubAppointment::STATUS_CANCELLED || !$start || !$end || !$resourceId) {
                continue;
            }

            $other = $repository->findGlobalCollision($resourceId, $start, $end, $sub->getId());

            if (!$other) {
                foreach ($reactivated as $earlier) {
                    if ($earlier->getResourceId() === $resourceId
                        && $earlier->getStart() < $end
                        && $earlier->getEnd() > $start
                    ) {
                        $other = $earlier;
                        break;
                    }
                }
            }

            if ($other) {
                throw SubAppointmentCollisionException::onReschedule($sub, $other, $locale);
            }

            $reactivated[] = $sub;
        }
    }

    private function createLogFromDimensionContent(AppointmentDimensionContent $dimensionContent, string $oldStatus): ?AppointmentStatusLog
    {
        if (!$dimensionContent->getResource()) {
            return null;
        }

        $user = $this->security->getUser();
        $userId = $user && method_exists($user, 'getId') ? $user->getId() : null;
        $userName = $user && method_exists($user, 'getUserIdentifier') ? $user->getUserIdentifier() : 'system';

        return new AppointmentStatusLog(
            $dimensionContent->getResource(),
            $oldStatus,
            $dimensionContent->getStatus() ?? 'unknown',
            null,
            $userId,
            $userName
        );
    }

    private function createLogFromSubAppointment(SubAppointment $subAppointment, string $oldStatus): ?AppointmentStatusLog
    {
        $user = $this->security->getUser();
        $userId = $user && method_exists($user, 'getId') ? $user->getId() : null;
        $userName = $user && method_exists($user, 'getUserIdentifier') ? $user->getUserIdentifier() : 'system';

        return new AppointmentStatusLog(
            $subAppointment->getAppointment(),
            $oldStatus,
            $subAppointment->getStatus(),
            $subAppointment,
            $userId,
            $userName
        );
    }
}
