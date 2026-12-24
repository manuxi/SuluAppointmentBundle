<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Controller\Admin;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use Manuxi\SuluAppointmentBundle\Exception\AppointmentCollisionException;
use Manuxi\SuluAppointmentBundle\Exception\SubAppointmentCollisionException;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use Manuxi\SuluAppointmentBundle\Repository\SubAppointmentRepository;
use Manuxi\SuluAppointmentBundle\Service\SubAppointmentStatusSelect;
use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/api')]
class SubAppointmentController
{
    use JsonRequestTrait;

    public function __construct(
        private AppointmentRepository $appointmentRepository,
        private SubAppointmentRepository $subAppointmentRepository,
        private SecurityCheckerInterface $securityChecker,
        private EntityManagerInterface $em,
        private SubAppointmentStatusSelect $statusSelect,
        private TranslatorInterface $translator,
        private MediaManagerInterface $mediaManager,
    ) {
    }

    // =========================================================
    // FLAT routes — required for Sulu's ListStore / ResourceRequester
    // =========================================================

    #[Route('/sub-appointments', name: 'sulu_appointment.get_sub-appointments', methods: ['GET'])]
    public function listAction(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $appointmentId = $request->query->get('appointmentId');
        if (!$appointmentId) {
            return new JsonResponse([
                '_embedded' => ['sub_appointments' => []],
                'total' => 0,
            ]);
        }

        $appointment = $this->findAppointmentOrFail($appointmentId);
        $subs = $this->subAppointmentRepository->findByAppointment($appointmentId);

        $defaultResource = $this->em->getRepository(Resource::class)
            ->findOneBy(['isDefault' => true, 'active' => true]);

        $parentResourceId = null;
        foreach ($appointment->getDimensionContents() as $content) {
            $resId = $content->getResourceId();
            if ($resId) {
                $parentResourceId = $resId;
                break;
            }
        }

        $statusColors = [];
        foreach (['scheduled', 'waiting', 'in_treatment', 'paused', 'completed', 'cancelled'] as $key) {
            $statusColors[$key] = $this->statusSelect->getColor($key);
        }

        return new JsonResponse([
            '_embedded' => [
                'sub_appointments' => array_map([$this, 'serialize'], $subs),
            ],
            'total' => count($subs),
            'parentId' => $appointmentId,
            'progress' => $appointment->getSubAppointmentProgress(),
            'defaultResource' => $defaultResource ? $defaultResource->getId() : null,
            'parentResource' => $parentResourceId,
            'statusColors' => $statusColors,
        ]);
    }

    #[Route('/sub-appointments/{id}', name: 'sulu_appointment.get_sub-appointment', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function getAction(int $id): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $sub = $this->subAppointmentRepository->find($id);
        if (!$sub) {
            throw new NotFoundHttpException('Sub-appointment not found.');
        }

        return new JsonResponse($this->serialize($sub));
    }

    #[Route('/sub-appointments/defaults', name: 'sulu_appointment.get_sub_appointment_defaults', methods: ['GET'], priority: 10)]
    public function getDefaults(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $appointmentId = $request->query->get('appointmentId');
        $durationMinutes = (int) $request->query->get('duration', 15);
        $locale = $request->query->get('locale', 'de');

        if (!$appointmentId) {
            $defaultStart = new DateTime();
            $defaultStart->setTime((int) $defaultStart->format('H'), (int) (ceil((int) $defaultStart->format('i') / 15) * 15), 0);

            $defaultResource = $this->em->getRepository(Resource::class)
                ->findOneBy(['isDefault' => true, 'active' => true]);

            return new JsonResponse([
                'start' => $defaultStart->format('c'),
                'end' => (clone $defaultStart)->modify("+{$durationMinutes} minutes")->format('c'),
                'defaultResource' => $defaultResource?->getId(),
            ]);
        }

        $appointment = $this->findAppointmentOrFail($appointmentId);

        // Determine the resource: prefer parent's resource, fallback to system default
        $parentResourceId = null;
        foreach ($appointment->getDimensionContents() as $content) {
            $resId = $content->getResourceId();
            if ($resId) {
                $parentResourceId = $resId;
                break;
            }
        }
        if (!$parentResourceId) {
            $defaultResource = $this->em->getRepository(Resource::class)
                ->findOneBy(['isDefault' => true, 'active' => true]);
            $parentResourceId = $defaultResource?->getId();
        }

        $subs = $appointment->getSubAppointments();

        $candidateStart = null;

        if (count($subs) === 0) {
            $content = $this->findBestContent($appointment, $locale);
            if ($content && $content->getStart()) {
                $candidateStart = clone $content->getStart();
            }
        } else {
            $latestEnd = null;
            foreach ($subs as $sub) {
                if (!$latestEnd || $sub->getEnd() > $latestEnd) {
                    $latestEnd = clone $sub->getEnd();
                }
            }
            if ($latestEnd) {
                $candidateStart = clone $latestEnd;
            }
        }

        if (!$candidateStart) {
            $candidateStart = new DateTime();
            $candidateStart->setTime((int) $candidateStart->format('H'), (int) (ceil((int) $candidateStart->format('i') / 15) * 15), 0);
        }

        $candidateEnd = (clone $candidateStart)->modify("+{$durationMinutes} minutes");

        return new JsonResponse([
            'start' => $candidateStart->format('c'),
            'end' => $candidateEnd->format('c'),
            'defaultResource' => $parentResourceId,
        ]);
    }

    private function findBestContent(Appointment $appointment, string $locale)
    {
        $draft = $appointment->getDimensionContents()->filter(function ($c) use ($locale) {
            return $c->getLocale() === $locale && $c->getStage() === 'draft';
        })->first() ?: null;

        if ($draft) {
            return $draft;
        }

        return $appointment->getDimensionContents()->filter(function ($c) use ($locale) {
            return $c->getLocale() === $locale && $c->getStage() === 'live';
        })->first() ?: null;
    }

    #[Route('/sub-appointments', name: 'sulu_appointment.post_sub-appointment', methods: ['POST'])]
    public function createAction(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'add');

        $data = $this->decodeJsonBody($request);
        $this->assertValidDateFields($data, ['start', 'end']);
        $appointmentId = $data['appointmentId'] ?? $request->query->get('appointmentId');

        if (!$appointmentId) {
            throw new BadRequestHttpException('appointmentId is required.');
        }

        $appointment = $this->findAppointmentOrFail($appointmentId);

        $resourceId = !empty($data['resource']) ? (string) $data['resource'] : null;

        if (!$resourceId) {
            $parentResourceId = null;
            foreach ($appointment->getDimensionContents() as $content) {
                $resId = $content->getResourceId();
                if ($resId) {
                    $parentResourceId = $resId;
                    break;
                }
            }

            if ($parentResourceId) {
                $resourceId = $parentResourceId;
            } else {
                $defaultResource = $this->em->getRepository(Resource::class)
                    ->findOneBy(['isDefault' => true, 'active' => true]);
                $resourceId = $defaultResource?->getId();
            }

            if (!$resourceId) {
                throw new BadRequestHttpException('Resource is required for sub-appointments.');
            }
        }

        $resource = $this->em->getRepository(Resource::class)->find($resourceId);
        if (!$resource) {
            throw new NotFoundHttpException('Resource not found.');
        }

        $start = isset($data['start']) ? $this->hydrateDateTime($data['start']) : null;
        $end = isset($data['end']) ? $this->hydrateDateTime($data['end']) : null;

        if ($start && !$end) {
            $end = (clone $start)->modify('+15 minutes');
        }

        $sub = new SubAppointment($appointment, $resource);
        $sub->setStart($start);
        $sub->setEnd($end);

        if (isset($data['notes'])) {
            $sub->setNotes($data['notes']);
        }
        if (isset($data['status'])) {
            $statusKey = SubAppointmentStatusSelect::fromFormValue($data['status']);
            if ($statusKey && in_array($statusKey, SubAppointment::VALID_STATUSES, true)) {
                $sub->setStatus($statusKey);
            }
        }

        $this->assertParentSlotIsFree($sub, $sub->getStatus());
        $this->assertSlotIsFree($sub, $request->query->get('locale', 'de'));

        $sub->setSortOrder($this->subAppointmentRepository->getNextSortOrder($appointmentId));
        $appointment->addSubAppointment($sub);
        $this->em->persist($sub);

        $this->adjustParentEndDate($appointment, $sub);
        $this->em->flush();

        return new JsonResponse($this->serialize($sub), 201);
    }

    #[Route('/sub-appointments/{id}', name: 'sulu_appointment.put_sub-appointment', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function updateAction(int $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'edit');

        $sub = $this->subAppointmentRepository->find($id);
        if (!$sub) {
            throw new NotFoundHttpException('Sub-appointment not found.');
        }

        $appointment = $sub->getAppointment();
        $data = $this->decodeJsonBody($request);
        $this->assertValidDateFields($data, ['start', 'end']);

        $newStatus = null;
        if (isset($data['status'])) {
            $statusKey = SubAppointmentStatusSelect::fromFormValue($data['status']);
            if ($statusKey && in_array($statusKey, SubAppointment::VALID_STATUSES, true)) {
                $newStatus = $statusKey;
            }
        }

        $wasCancelled = $sub->getStatus() === SubAppointment::STATUS_CANCELLED;

        // Same rule as the status PATCH: a sub-appointment of a cancelled
        // appointment that ends up active brings the appointment back.
        if ($newStatus !== null) {
            $this->assertParentSlotIsFree($sub, $newStatus);
        }

        if (array_key_exists('resource', $data)) {
            $resource = $this->em->getRepository(Resource::class)->find((string) $data['resource']);
            if (!$resource) {
                throw new NotFoundHttpException('Resource not found.');
            }
            $sub->setResource($resource);
        }

        if (isset($data['start'])) {
            $sub->setStart($this->hydrateDateTime($data['start']));
        }
        if (isset($data['end'])) {
            $sub->setEnd($this->hydrateDateTime($data['end']));
        }

        if (isset($data['notes'])) {
            $sub->setNotes($data['notes']);
        }
        if ($newStatus !== null) {
            $sub->setStatus($newStatus);
        }
        if (isset($data['sortOrder'])) {
            $sub->setSortOrder((int) $data['sortOrder']);
        }

        $this->assertSlotIsFree($sub, $request->query->get('locale', 'de'), $wasCancelled);

        $this->adjustParentEndDate($appointment, $sub);
        $this->em->flush();

        return new JsonResponse($this->serialize($sub));
    }

    #[Route('/sub-appointments/{id}', name: 'sulu_appointment.delete_sub-appointment', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function deleteAction(int $id): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'delete');

        $sub = $this->subAppointmentRepository->find($id);
        if (!$sub) {
            throw new NotFoundHttpException('Sub-appointment not found.');
        }

        $appointment = $sub->getAppointment();
        $appointment->removeSubAppointment($sub);
        $this->em->remove($sub);
        $this->em->flush();

        return new JsonResponse(null, 204);
    }

    // =========================================================
    // Additional endpoints (used by Drawer, not by ListStore)
    // =========================================================

    #[Route('/sub-appointments/{id}/status', name: 'sulu_appointment.patch_sub-appointment-status', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function changeStatusAction(int $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'edit');

        $sub = $this->subAppointmentRepository->find($id);
        if (!$sub) {
            throw new NotFoundHttpException('Sub-appointment not found.');
        }

        $data = $this->decodeJsonBody($request);

        if (!isset($data['status']) || !in_array($data['status'], SubAppointment::VALID_STATUSES, true)) {
            throw new BadRequestHttpException('Valid status is required.');
        }

        $wasCancelled = $sub->getStatus() === SubAppointment::STATUS_CANCELLED;
        $this->assertParentSlotIsFree($sub, $data['status']);
        $sub->setStatus($data['status']);

        // Only a cancelled sub-appointment gives its slot free; any other status keeps it.
        if ($wasCancelled) {
            $this->assertSlotIsFree($sub, $request->query->get('locale', 'de'), true);
        }

        $this->em->flush();

        return new JsonResponse($this->serialize($sub));
    }

    #[Route('/sub-appointments/reorder', name: 'sulu_appointment.put_sub-appointment-reorder', methods: ['PUT'])]
    public function reorderAction(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'edit');

        $data = $this->decodeJsonBody($request);
        $appointmentId = $data['appointmentId'] ?? $request->query->get('appointmentId');

        if (!$appointmentId || !isset($data['ids']) || !is_array($data['ids'])) {
            throw new BadRequestHttpException('appointmentId and array of IDs required.');
        }

        $this->subAppointmentRepository->reorder($appointmentId, $data['ids']);

        return new JsonResponse(['success' => true]);
    }

    #[Route('/sub-appointments/check-collision', name: 'sulu_appointment.get_sub-appointment-check-collision', methods: ['GET'])]
    public function checkCollisionEndpoint(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $start = $this->hydrateDateTime($request->query->get('start'));
        $end = $this->hydrateDateTime($request->query->get('end'));
        $resourceParam = $request->query->all()['resource'] ?? null;
        $resourceId = is_array($resourceParam) ? (string) ($resourceParam['id'] ?? current($resourceParam) ?? '') : (string) $resourceParam;
        $excludeRaw = $request->query->get('exclude', '');
        $excludeId = ($excludeRaw !== '' && $excludeRaw !== null) ? (int) $excludeRaw : 0;

        if (!$start || !$end || !$resourceId) {
            return new JsonResponse(['collision' => false]);
        }

        $collision = $this->subAppointmentRepository->hasGlobalCollision(
            $resourceId,
            $start,
            $end,
            $excludeId ?: null
        );

        return new JsonResponse(['collision' => $collision]);
    }

    // =========================================================
    // Private helpers
    // =========================================================

    private function serialize(SubAppointment $sub): array
    {
        $resource = $sub->getResource();
        $resourceIcon = $resource->getIcon();

        $resourceDim = $resource ? $resource->getDimensionContents()->first() : null;
        $resourceName = $resourceDim ? $resourceDim->getTitle() : '';

        $resourceDisplay = $resourceIcon
            ? $resourceIcon . ' ' . $resourceName
            : $resourceName;

        return [
            'id' => $sub->getId(),
            'appointmentId' => $sub->getAppointment()->getId(),
            'resource' => $resource->getId(),
            'resourceName' => $resourceName,
            'resourceType' => $resource->getType(),
            'resourceColor' => $resource->getColor(),
            'resourceIcon' => $resourceIcon,
            'resourceDisplay' => $resourceDisplay,
            'thumbnails' => $this->getResourceThumbnails($resource),
            'typeColor' => $this->statusSelect->getColor($sub->getStatus()),
            'typeName' => $this->translator->trans('sulu_appointment.sub_status.' . $sub->getStatus(), [], 'admin'),
            'typeRaw' => $sub->getStatus(),
            'start' => $sub->getStart()?->format(\DATE_ATOM),
            'end' => $sub->getEnd()?->format(\DATE_ATOM),
            'startTime' => $sub->getStart()?->format('H:i'),
            'endTime' => $sub->getEnd()?->format('H:i'),
            'status' => $sub->getStatus(),
            'sortOrder' => $sub->getSortOrder(),
            'notes' => $sub->getNotes(),
            'created' => $sub->getCreated()->format(\DATE_ATOM),
            'changed' => $sub->getChanged()->format(\DATE_ATOM),
        ];
    }

    private function getResourceThumbnails(Resource $resource): ?array
    {
        $resourceDim = $resource->getDimensionContents()->first();
        $image = $resourceDim ? $resourceDim->getImage() : null;
        if (!$image) {
            return null;
        }

        try {
            $thumbnails = $this->mediaManager->getById($image->getId(), 'en')->getThumbnails();
            return empty($thumbnails) ? null : $thumbnails;
        } catch (\Exception) {
            return null;
        }
    }

    private function findAppointmentOrFail(string $uuid): Appointment
    {
        $appointment = $this->appointmentRepository->findOneByUuid($uuid);
        if (!$appointment) {
            throw new NotFoundHttpException('Appointment not found.');
        }
        return $appointment;
    }

    /**
     * The one collision rule for sub-appointments (SubAppointmentRepository::
     * findGlobalCollision): a sub-appointment that is not cancelled occupies
     * its resource from start to end. Checked with the values the
     * sub-appointment has after the change, so a cancelled one never collides.
     *
     * @throws SubAppointmentCollisionException 409
     */
    private function assertSlotIsFree(SubAppointment $sub, string $locale, bool $reactivated = false): void
    {
        $start = $sub->getStart();
        $end = $sub->getEnd();
        $resourceId = $sub->getResourceId();

        if ($sub->getStatus() === SubAppointment::STATUS_CANCELLED || !$start || !$end || !$resourceId) {
            return;
        }

        $other = $this->subAppointmentRepository->findGlobalCollision($resourceId, $start, $end, $sub->getId());
        if (!$other) {
            return;
        }

        if ($sub->getId() === null) {
            throw SubAppointmentCollisionException::forNewSlot($sub->getResource(), $start, $end, $other, $locale);
        }

        throw $reactivated
            ? SubAppointmentCollisionException::onReactivation($sub, $other, $locale)
            : SubAppointmentCollisionException::forSlot($sub, $other, $locale);
    }

    /**
     * An active sub-appointment under a cancelled appointment (reactivated by
     * status PATCH or PUT, or created by POST) brings the appointment back: AppointmentStatusSubscriber
     * recalculates it in postFlush (Appointment::recalculateStatus() writes
     * the first dimension row), and that recalculation checks nothing. So the
     * appointment's own slot is checked here, before anything changes, with
     * the rule AppointmentController applies when an appointment is
     * reactivated.
     *
     * @throws AppointmentCollisionException 409
     */
    private function assertParentSlotIsFree(SubAppointment $sub, string $newStatus): void
    {
        if ($newStatus === SubAppointment::STATUS_CANCELLED) {
            return;
        }

        $appointment = $sub->getAppointment();
        $content = $appointment->getDimensionContents()->first();
        if (!$content instanceof AppointmentDimensionContent || $content->getStatus() !== 'cancelled') {
            return;
        }

        $resourceId = $content->getResourceId();
        $start = $content->getStart();
        if (!$resourceId || !$start) {
            return;
        }

        $end = $content->getEnd() ?? (clone $start)->modify('+15 minutes');

        if ($this->appointmentRepository->hasCollision((string) $resourceId, $start, $end, $appointment->getId())) {
            throw new AppointmentCollisionException('Another appointment already exists for this resource in the specified time range.');
        }
    }

    private function adjustParentEndDate(Appointment $appointment, SubAppointment $sub): void
    {
        $subEnd = $sub->getEnd();
        if (!$subEnd) {
            return;
        }

        foreach ($appointment->getDimensionContents() as $content) {
            $parentEnd = $content->getEnd();
            if (!$parentEnd || $subEnd > $parentEnd) {
                $content->setEnd(clone $subEnd);
            }
        }
    }

    private function hydrateDateTime(?string $value): ?\DateTime
    {
        if (!$value) {
            return null;
        }
        try {
            return new DateTime($value);
        } catch (\Exception) {
            return null;
        }
    }
}