<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\EventSubscriber;

use Doctrine\ORM\Event\PreUpdateEventArgs;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentStatusLog;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;

class AppointmentStatusSubscriber
{
    private Security $security;
    private LoggerInterface $logger;

    private array $logsToPersist = [];
    private array $parentsToRecalculate = [];

    public function __construct(Security $security, LoggerInterface $logger)
    {
        $this->security = $security;
        $this->logger = $logger;
    }

    public function prePersist(\Doctrine\ORM\Event\PrePersistEventArgs $args): void
    {
        $entity = $args->getObject();
        $class = get_class($entity);
        $this->logger->info('[StatusSubscriber] prePersist fired for: ' . $class);

        if ($entity instanceof AppointmentDimensionContent && $entity->getResource()) {
            $this->logger->info('[StatusSubscriber] prePersist: AppointmentDimensionContent, status=' . ($entity->getStatus() ?? 'null'));
            if ($entity->getStatus()) {
                $log = $this->createLogFromDimensionContent($entity, 'created');
                if ($log) {
                    $this->logsToPersist[] = $log;
                    $this->logger->info('[StatusSubscriber] prePersist: DimensionContent log queued');
                }
            }
        } elseif ($entity instanceof SubAppointment) {
            $this->logger->info('[StatusSubscriber] prePersist: SubAppointment, status=' . $entity->getStatus());
            $log = $this->createLogFromSubAppointment($entity, 'created');
            if ($log) {
                $this->logsToPersist[] = $log;
                $this->parentsToRecalculate[$entity->getAppointment()->getId()] = $entity->getAppointment();
                $this->logger->info('[StatusSubscriber] prePersist: SubAppointment log queued, parent queued for recalc');
            }
        }
    }

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        $class = get_class($entity);
        $changedFields = array_keys($args->getEntityChangeSet());
        $this->logger->info('[StatusSubscriber] preUpdate fired for: ' . $class . ', changed fields: ' . implode(', ', $changedFields));

        if ($entity instanceof AppointmentDimensionContent && $entity->getResource()) {
            if ($args->hasChangedField('status')) {
                $oldStatus = $args->getOldValue('status') ?? 'unknown';
                $newStatus = $args->getNewValue('status') ?? 'unknown';
                $this->logger->info('[StatusSubscriber] preUpdate: DimensionContent status changed: ' . $oldStatus . ' -> ' . $newStatus);
                $log = $this->createLogFromDimensionContent($entity, (string) $oldStatus);
                if ($log) {
                    $this->logsToPersist[] = $log;
                }
            } else {
                $this->logger->info('[StatusSubscriber] preUpdate: DimensionContent but status NOT changed');
            }
        } elseif ($entity instanceof SubAppointment) {
            if ($args->hasChangedField('status')) {
                $oldStatus = $args->getOldValue('status') ?? 'unknown';
                $newStatus = $args->getNewValue('status') ?? 'unknown';
                $this->logger->info('[StatusSubscriber] preUpdate: SubAppointment status changed: ' . $oldStatus . ' -> ' . $newStatus);
                $log = $this->createLogFromSubAppointment($entity, (string) $oldStatus);
                if ($log) {
                    $this->logsToPersist[] = $log;
                    $this->parentsToRecalculate[$entity->getAppointment()->getId()] = $entity->getAppointment();
                    $this->logger->info('[StatusSubscriber] preUpdate: SubAppointment log queued, parent queued for recalc');
                }
            } else {
                $this->logger->info('[StatusSubscriber] preUpdate: SubAppointment but status NOT changed, changed fields: ' . implode(', ', $changedFields));
            }
        }
    }

    public function postFlush(\Doctrine\ORM\Event\PostFlushEventArgs $args): void
    {
        if (empty($this->logsToPersist) && empty($this->parentsToRecalculate)) {
            return;
        }

        $this->logger->info('[StatusSubscriber] postFlush: ' . count($this->logsToPersist) . ' logs to persist, ' . count($this->parentsToRecalculate) . ' parents to recalculate');

        $em = $args->getObjectManager();
        $needsFlush = false;

        if (!empty($this->logsToPersist)) {
            foreach ($this->logsToPersist as $log) {
                $em->persist($log);
                $this->logger->info('[StatusSubscriber] postFlush: persisting log ' . $log->getPreviousStatus() . ' -> ' . $log->getNewStatus());
            }
            $this->logsToPersist = [];
            $needsFlush = true;
        }

        if (!empty($this->parentsToRecalculate)) {
            foreach ($this->parentsToRecalculate as $appointment) {
                $items = $appointment->getDimensionContents();
                $this->logger->info('[StatusSubscriber] postFlush: recalculating parent ' . $appointment->getId() . ', dimensionContents count=' . ($items ? $items->count() : 'null'));

                if (!$items || $items->isEmpty()) {
                    $this->logger->warning('[StatusSubscriber] postFlush: no dimensionContents for appointment ' . $appointment->getId());
                    continue;
                }

                $dimensionContent = $items->first();
                if ($dimensionContent instanceof AppointmentDimensionContent) {
                    $oldStatus = $dimensionContent->getStatus();
                    $this->logger->info('[StatusSubscriber] postFlush: before recalculate, current status=' . ($oldStatus ?? 'null'));

                    $appointment->recalculateStatus();
                    $newStatus = $dimensionContent->getStatus();
                    $this->logger->info('[StatusSubscriber] postFlush: after recalculate, new status=' . ($newStatus ?? 'null'));

                    if ($newStatus !== $oldStatus) {
                        $em->persist($dimensionContent);
                        $needsFlush = true;
                        $this->logger->info('[StatusSubscriber] postFlush: parent status changed, will flush');
                    } else {
                        $this->logger->info('[StatusSubscriber] postFlush: parent status unchanged');
                    }
                } else {
                    $this->logger->warning('[StatusSubscriber] postFlush: first dimensionContent is not AppointmentDimensionContent: ' . get_class($dimensionContent));
                }
            }
            $this->parentsToRecalculate = [];
        }

        if ($needsFlush) {
            $this->logger->info('[StatusSubscriber] postFlush: flushing...');
            try {
                $em->flush();
                $this->logger->info('[StatusSubscriber] postFlush: flush successful');
            } catch (\Throwable $e) {
                $this->logger->error('[StatusSubscriber] postFlush: flush FAILED: ' . $e->getMessage());
                throw $e;
            }
        }
    }

    private function createLogFromDimensionContent(AppointmentDimensionContent $dimensionContent, string $oldStatus): ?AppointmentStatusLog
    {
        if (!$dimensionContent->getResource()) {
            $this->logger->warning('[StatusSubscriber] createLogFromDimensionContent: no resource (appointment), skipping');
            return null;
        }

        $user = $this->security->getUser();
        $userId = $user && method_exists($user, 'getId') ? $user->getId() : null;
        $userName = $user && method_exists($user, 'getUserIdentifier') ? $user->getUserIdentifier() : 'system';

        $log = new AppointmentStatusLog(
            $dimensionContent->getResource(),
            $oldStatus,
            $dimensionContent->getStatus() ?? 'unknown',
            null,
            $userId,
            $userName
        );

        return $log;
    }

    private function createLogFromSubAppointment(SubAppointment $subAppointment, string $oldStatus): ?AppointmentStatusLog
    {
        $user = $this->security->getUser();
        $userId = $user && method_exists($user, 'getId') ? $user->getId() : null;
        $userName = $user && method_exists($user, 'getUserIdentifier') ? $user->getUserIdentifier() : 'system';

        $log = new AppointmentStatusLog(
            $subAppointment->getAppointment(),
            $oldStatus,
            $subAppointment->getStatus(),
            $subAppointment,
            $userId,
            $userName
        );

        return $log;
    }
}
