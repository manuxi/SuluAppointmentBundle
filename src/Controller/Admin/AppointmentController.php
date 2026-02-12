<?php

namespace Manuxi\SuluAppointmentBundle\Controller\Admin;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Manuxi\SuluAppointmentBundle\Service\AppointmentStatusSelect;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentCreatedEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentModifiedEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentRemovedEvent;
use Sulu\Bundle\ActivityBundle\Application\Collector\DomainEventCollectorInterface;
use Sulu\Bundle\TrashBundle\Application\TrashManager\TrashManagerInterface;

#[Route('/admin/api')]
class AppointmentController
{

    public function __construct(
        private AppointmentRepository $repository,
        private SecurityCheckerInterface $securityChecker,
        private EntityManagerInterface $em,
        private AppointmentStatusSelect $statusSelect,
        private DomainEventCollectorInterface $domainEventCollector,
        private TrashManagerInterface $trashManager,
    ) {
    }

    #[Route('/appointments', name: 'sulu_appointment.get_appointments', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $locale = $request->query->get('locale', 'de');
        $date = $request->query->get('date');

        if ($date && $startDate = $this->hydrateDateTime($date)) {
            $start = $startDate;
            $end = (clone $start)->modify('+1 day');
        } else {
            $start = ($request->query->has('start') && $s = $this->hydrateDateTime($request->query->get('start')))
                ? $s
                : new \DateTime('first day of this month');
            $end = ($request->query->has('end') && $e = $this->hydrateDateTime($request->query->get('end')))
                ? $e
                : new \DateTime('last day of this month');
        }

        $showCompleted = $request->query->getBoolean('showCompleted', false);

        // Fetch all appointments (no DB filtering for status) to avoid "ghost" appointments (Draft filtered out, Live showing up)
        $appointments = $this->repository->findForCalendar($locale, $start, $end, null, []);

        $data = [];
        foreach ($appointments as $appointment) {
            $content = $this->findBestContent($appointment, $locale);

            if (!$content) {
                continue;
            }

            // Filter out completed appointments if not requested
            // We do this here instead of DB to ensure we check the *current best* status (e.g. Draft might be Completed while Live is Scheduled)
            if (!$showCompleted && $content->getStatus() === 'completed') {
                continue;
            }

            $data[] = $this->serializeContent($appointment, $content, false);
        }

        return new JsonResponse([
            '_embedded' => ['appointments' => $data],
            'total' => count($data),
        ]);
    }

    #[Route('/appointments/{id}', name: 'sulu_appointment.delete', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        $this->securityChecker->checkPermission(Appointment::SECURITY_CONTEXT, 'delete');

        $appointment = $this->repository->findOneByUuid($id);
        if (!$appointment) {
            return new JsonResponse(['error' => 'Appointment not found'], 404);
        }

        $this->trashManager->store(Appointment::RESOURCE_KEY, $appointment);
        $this->em->remove($appointment);

        $this->domainEventCollector->collect(new AppointmentRemovedEvent($appointment));
        $this->em->flush();

        return new JsonResponse(null, 204);
    }

    #[Route('/appointments/bulk-arrived', name: 'sulu_appointment.bulk_arrived', methods: ['POST'])]
    public function bulkArrived(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission(Appointment::SECURITY_CONTEXT, 'edit');

        $data = json_decode($request->getContent(), true);
        $ids = $data['ids'] ?? [];
        $locale = $request->query->get('locale', 'de');
        $now = new \DateTime();
        $updated = [];

        foreach ($ids as $id) {
            $appointment = $this->repository->findOneByUuid((string) $id);
            if (!$appointment) {
                continue;
            }

            $content = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
            if (!$content) {
                continue;
            }

            $content->setStatus('arrived');
            if ($content->getArrivedAt() === null) {
                $content->setArrivedAt($now);
            }

            $this->domainEventCollector->collect(new AppointmentModifiedEvent($appointment));
            $updated[] = $this->serializeContent($appointment, $content);
        }

        $this->em->flush();

        return new JsonResponse([
            '_embedded' => ['appointments' => $updated],
            'total' => count($updated),
        ]);
    }

    #[Route('/appointments/bulk-completed', name: 'sulu_appointment.bulk_completed', methods: ['POST'])]
    public function bulkCompleted(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission(Appointment::SECURITY_CONTEXT, 'edit');

        $data = json_decode($request->getContent(), true);
        $ids = $data['ids'] ?? [];
        $locale = $request->query->get('locale', 'de');
        $updated = [];

        foreach ($ids as $id) {
            $appointment = $this->repository->findOneByUuid((string) $id);
            if (!$appointment) {
                continue;
            }

            $content = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
            if (!$content) {
                continue;
            }

            $content->setStatus('completed');
            $this->domainEventCollector->collect(new AppointmentModifiedEvent($appointment));
            $updated[] = $this->serializeContent($appointment, $content);
        }

        $this->em->flush();

        return new JsonResponse([
            '_embedded' => ['appointments' => $updated],
            'total' => count($updated),
        ]);
    }

    #[Route('/appointments/{id}', name: 'sulu_appointment.get_appointment', methods: ['GET'])]
    public function getAppointment(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $locale = $request->query->get('locale', 'de');
        $appointment = $this->repository->findOneByUuid($id);

        if (!$appointment) {
            return new JsonResponse(['error' => 'Appointment not found'], 404);
        }

        $content = $this->findBestContent($appointment, $locale);

        if (!$content) {
            return new JsonResponse(['error' => 'Content not found for locale'], 404);
        }

        return new JsonResponse($this->serializeContent($appointment, $content, true));
    }

    #[Route('/appointments', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'add');

        $data = json_decode($request->getContent(), true);
        $locale = $request->query->get('locale', 'de');
        $action = $request->query->get('action');

        // Collision Check
        if ($this->hasCollision($data)) {
            return new JsonResponse([
                'code' => 5003,
                'message' => 'Collision detected',
                'detail' => 'Another appointment exists for this resource in the specified time range.'
            ], 409);
        }

        $appointment = new Appointment();
        $this->em->persist($appointment);

        try {
            $draftContent = $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT, $data);

            if ($action === 'publish') {
                $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE, $data);
            }
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse([
                'code' => 400,
                'message' => 'sulu_appointment.errors.start_after_end',
                'errors' => [
                    [
                        'property' => 'end',
                        'message' => 'sulu_appointment.errors.start_after_end',
                    ],
                ],
            ], 400);
        }

        $this->domainEventCollector->collect(new AppointmentCreatedEvent($appointment));
        $this->em->flush();

        return new JsonResponse($this->serializeContent($appointment, $draftContent, true), 201);
    }

    #[Route('/appointments/{id}', methods: ['PUT'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'edit');

        $appointment = $this->repository->findOneByUuid($id);
        if (!$appointment) {
            return new JsonResponse(['error' => 'Appointment not found'], 404);
        }

        $locale = $request->query->get('locale', 'de');
        $action = $request->query->get('action');
        $data = json_decode($request->getContent(), true);

        // Collision Check
        if ($this->hasCollision($data, $id)) {
            return new JsonResponse([
                'code' => 5003,
                'message' => 'Collision detected',
                'detail' => 'Another appointment exists for this resource in the specified time range.'
            ], 409);
        }

        try {
            $draftContent = $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT, $data);

            if ($action === 'publish') {
                $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE, $data);
            } else {
                $liveContent = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);
                if ($liveContent) {
                    $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE, $data);
                }
            }
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse([
                'code' => 400,
                'message' => 'sulu_appointment.errors.start_after_end',
                'errors' => [
                    [
                        'property' => 'end',
                        'message' => 'sulu_appointment.errors.start_after_end',
                    ],
                ],
            ], 400);
        }

        $this->domainEventCollector->collect(new AppointmentModifiedEvent($appointment));
        $this->em->flush();

        return new JsonResponse($this->serializeContent($appointment, $draftContent, true));
    }

    #[Route('/appointments/{id}', methods: ['POST'])]
    public function postTriggerAction(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'edit');

        $appointment = $this->repository->findOneByUuid($id);
        if (!$appointment) {
            return new JsonResponse(['error' => 'Appointment not found'], 404);
        }

        $action = $request->query->get('action');
        $locale = $request->query->get('locale', 'de');

        switch ($action) {
            case 'publish':
                $draft = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
                if (!$draft) {
                    $draft = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);
                }
                if (!$draft) {
                    return new JsonResponse(['error' => 'No content found'], 404);
                }

                $data = [
                    'title' => $draft->getTitle(),
                    'description' => $draft->getDescription(),
                    'notes' => $draft->getNotes(),
                    'start' => $draft->getStart() ? $draft->getStart()->format(DATE_ATOM) : null,
                    'end' => $draft->getEnd() ? $draft->getEnd()->format(DATE_ATOM) : null,
                    'status' => $draft->getStatus(),
                    'resource' => $draft->getResourceId(),
                ];

                $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE, $data);
                $this->em->flush();
                return new JsonResponse($this->serializeContent($appointment, $draft, true));

            case 'unpublish':
                $live = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);
                if ($live) {
                    $this->em->remove($live);
                    $this->em->flush();
                }
                $draft = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
                return new JsonResponse($this->serializeContent($appointment, $draft, true));

            default:
                return new JsonResponse(['error' => 'Invalid action'], 400);
        }
    }

    private function findContent(Appointment $appointment, string $locale, string $stage): ?AppointmentDimensionContent
    {
        return $appointment->getDimensionContents()->filter(function (AppointmentDimensionContent $c) use ($locale, $stage) {
            return $c->getLocale() === $locale && $c->getStage() === $stage;
        })->first() ?: null;
    }

    private function findBestContent(Appointment $appointment, string $locale): ?AppointmentDimensionContent
    {
        $draft = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
        if ($draft) {
            return $draft;
        }

        return $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);
    }

    private function createOrUpdateContent(Appointment $appointment, string $locale, string $stage, array $data): AppointmentDimensionContent
    {
        $content = $this->findContent($appointment, $locale, $stage);

        if (!$content) {
            $content = new AppointmentDimensionContent($appointment);
            $content->setLocale($locale);
            $content->setStage($stage);
            $appointment->addDimensionContent($content);
            $this->em->persist($content);
        }

        if (array_key_exists('title', $data))
            $content->setTitle($data['title']);
        if (array_key_exists('description', $data))
            $content->setDescription($data['description']);
        if (array_key_exists('notes', $data))
            $content->setNotes($data['notes']);
        if (array_key_exists('status', $data)) {
            $oldStatus = $content->getStatus();
            /*$content->setStatus($data['status']);*/
            $content->setStatus(
                AppointmentStatusSelect::fromFormValue($data['status'])
            );
            // Auto-set arrivedAt when status changes to 'arrived'
            if ($data['status'] === 'arrived' && $oldStatus !== 'arrived' && $content->getArrivedAt() === null) {
                $content->setArrivedAt(new \DateTime());
            }
        }

        if (isset($data['start'])) {
            $content->setStart($this->hydrateDateTime($data['start']));
        }
        if (isset($data['end'])) {
            $content->setEnd($this->hydrateDateTime($data['end']));
        }

        // Auto-set end to start + 15 min if start is provided but end is not
        if (isset($data['start']) && !isset($data['end']) && $content->getEnd() === null) {
            $autoEnd = $this->hydrateDateTime($data['start']);
            if ($autoEnd) {
                $autoEnd->modify('+15 minutes');
                $content->setEnd($autoEnd);
            }
        }

        if (isset($data['arrivedAt']))
            $content->setArrivedAt($this->hydrateDateTime($data['arrivedAt']));

        if (array_key_exists('resource', $data)) {
            $resId = $data['resource'];
            if ($resId) {
                $resource = $this->em->getRepository(Resource::class)->find($resId);
                $content->setAppointmentResource($resource);
            } else {
                $content->setAppointmentResource(null);
            }
        }

        if ($content->getStart() && $content->getEnd() && $content->getStart() > $content->getEnd()) {
            throw new \InvalidArgumentException('Start time cannot be after end time.');
        }

        return $content;
    }

    private function serializeContent(
        Appointment $appointment,
        ?AppointmentDimensionContent $content,
        bool $forForm = false
    ): array {
        if (!$content) {
            return ['id' => $appointment->getId()];
        }

        $rawStatus = $content->getStatus() ?? $this->statusSelect->getDefaultValue();

        $isPublished = false;
        $publishedDate = null;

        $live = $this->findContent($appointment, $content->getLocale(), DimensionContentInterface::STAGE_LIVE);
        if ($live) {
            $isPublished = true;
            $publishedDate = new \DateTime();
        }

        return [
            'id' => $appointment->getId(),
            'title' => $content->getTitle(),
            'description' => $content->getDescription(),
            'notes' => $content->getNotes(),
            'start' => $content->getStart() ? $content->getStart()->format(DATE_ATOM) : null,
            'end' => $content->getEnd() ? $content->getEnd()->format(DATE_ATOM) : null,
            'arrivedAt' => $content->getArrivedAt() ? $content->getArrivedAt()->format(DATE_ATOM) : null,
            'startTime' => $content->getStart() ? $content->getStart()->format('H:i') : null,
            'endTime' => $content->getEnd() ? $content->getEnd()->format('H:i') : null,
            'arrivedAtTime' => $content->getArrivedAt() ? $content->getArrivedAt()->format('H:i') : null,
            'waitingTime' => $this->computeWaitingTime($content),
            'status' => $rawStatus,

            // Enrichment für type_color Transformer (Liste)
            'typeColor' => $this->statusSelect->getColor($rawStatus),
            'typeName' => $this->statusSelect->getStatusName($rawStatus),
            'typeRaw' => $rawStatus,
            'resource' => $content->getResourceId(),
            'resourceId' => $content->getResourceId(),
            'publishedState' => $isPublished,
            'published' => $publishedDate ? $publishedDate->format(DATE_ATOM) : null,
        ];
    }

    private function computeWaitingTime(AppointmentDimensionContent $content): ?string
    {
        $arrivedAt = $content->getArrivedAt();
        if (!$arrivedAt) {
            return null;
        }

        $now = new \DateTime();
        $diff = $arrivedAt->diff($now);

        $totalMinutes = ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;

        if ($totalMinutes < 60) {
            return $totalMinutes . ' min';
        }

        return $diff->h . ' h ' . $diff->i . ' min';
    }

    private function hasCollision(array $data, ?string $excludeUuid = null): bool
    {
        if (empty($data['resource'])) {
            return false;
        }

        if (empty($data['start'])) {
            return false; // Can't check without start
        }

        $resourceId = (int) $data['resource'];
        $start = $this->hydrateDateTime($data['start']);

        if (!$start) {
            return false;
        }

        if (!empty($data['end'])) {
            $end = $this->hydrateDateTime($data['end']);
        } else {
            $end = (clone $start)->modify('+15 minutes');
        }

        if (!$end) {
            return false;
        }

        return $this->repository->hasCollision($resourceId, $start, $end, $excludeUuid);
    }

    private function hydrateDateTime($value): ?\DateTime
    {
        if (empty($value) || $value === 'undefined' || $value === 'null') {
            return null;
        }

        if (is_array($value)) {
            if (isset($value['date'])) {
                $dateStr = $value['date'];
                if (isset($value['time'])) {
                    $dateStr = explode('T', $dateStr)[0] . ' ' . $value['time'];
                }
                $value = $dateStr;
            } else {
                return null;
            }
        }

        try {
            return new \DateTime($value);
        } catch (\Exception $e) {
            return null;
        }
    }
}