<?php

namespace Manuxi\SuluAppointmentBundle\Controller\Admin;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class AppointmentController
{
    public function __construct(
        private AppointmentRepository $repository,
        private SecurityCheckerInterface $securityChecker,
        private EntityManagerInterface $em
    ) {
    }

    #[Route('/admin/api/appointments', name: 'sulu_appointment.get_appointments', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $locale = $request->query->get('locale', 'de');
        $date = $request->query->get('date');

        // Calendar View defaults to LIVE content unless specified otherwise
        // Use 'draft' if you want to see drafts in calendar (e.g. for preview)
        $stage = $request->query->get('stage', DimensionContentInterface::STAGE_LIVE);

        if ($date) {
            $start = new \DateTime($date);
            $end = (clone $start)->modify('+1 day');
        } else {
            $start = $request->query->has('start') ? new \DateTime($request->query->get('start')) : new \DateTime('first day of this month');
            $end = $request->query->has('end') ? new \DateTime($request->query->get('end')) : new \DateTime('last day of this month');
        }

        $appointments = $this->repository->findForCalendar($locale, $start, $end);

        $data = [];
        foreach ($appointments as $appointment) {
            $content = $this->findContent($appointment, $locale, $stage);

            // Fallback: If requesting LIVE but none exists, do not show (strict live mode)
            // Or if strict filtering is desired. For now, strict.
            if (!$content) {
                continue;
            }

            $data[] = $this->serializeContent($appointment, $content);
        }

        return new JsonResponse([
            '_embedded' => ['appointments' => $data],
            'total' => count($data),
        ]);
    }

    #[Route('/admin/api/appointments/{id}', name: 'sulu_appointment.get_appointment', methods: ['GET'])]
    public function getAppointment(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $locale = $request->query->get('locale', 'de');
        $appointment = $this->repository->findOneByUuid($id);

        if (!$appointment) {
            return new JsonResponse(['error' => 'Appointment not found'], 404);
        }

        // Edit Form: Always try to get DRAFT first, then fall back to LIVE
        $content = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
        if (!$content) {
            $content = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);
        }

        if (!$content) {
            // Should not happen if appointment exists, but returning 404 implies "not found in this locale"
            // However, for creating a new translation, frontend usually sends a request.
            // If we just return 404, Sulu might think it needs to create it.
            return new JsonResponse(['error' => 'Content not found for locale'], 404);
        }

        return new JsonResponse($this->serializeContent($appointment, $content));
    }

    #[Route('/admin/api/appointments', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'add');

        $data = json_decode($request->getContent(), true);
        $locale = $request->query->get('locale', 'de');
        $action = $request->query->get('action');

        $appointment = new Appointment();
        $this->em->persist($appointment);

        // 1. Create DRAFT
        $draftContent = $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT, $data);

        // 2. If 'publish', also create LIVE
        if ($action === 'publish') {
            $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE, $data);
        }

        $this->em->flush();

        return new JsonResponse($this->serializeContent($appointment, $draftContent), 201);
    }

    #[Route('/admin/api/appointments/{id}', methods: ['PUT'])]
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

        // 1. Update DRAFT
        $draftContent = $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT, $data);

        // 2. Handle Publish Action
        if ($action === 'publish') {
            // Copy data from DRAFT (which includes $data merged with existing) to LIVE
            // We can just pass $data if it's complete, BUT $draftContent might have merely patched fields.
            // Safer: Serialize draftContent and pass it?
            // Or simpler: Just re-run createOrUpdateContent with the same $data, assuming $data contains the *changes* from form.
            // Problem: If form only sends partial data (patch), and LIVE didn't exist...
            // Standard edit form sends FULL data.
            $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE, $data);
        }

        $this->em->flush();

        return new JsonResponse($this->serializeContent($appointment, $draftContent));
    }

    #[Route('/admin/api/appointments/{id}', methods: ['POST'])]
    public function postTriggerAction(string $id, Request $request): JsonResponse
    {
        // Permission check inside specific actions or general 'edit'?
        // 'publish' needs LIVE permission usually.
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'edit'); // Minimum

        $appointment = $this->repository->findOneByUuid($id);
        if (!$appointment) {
            return new JsonResponse(['error' => 'Appointment not found'], 404);
        }

        $action = $request->query->get('action');
        $locale = $request->query->get('locale', 'de');

        switch ($action) {
            case 'publish':
                // Copy DRAFT -> LIVE
                $draft = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
                if (!$draft) {
                    return new JsonResponse(['error' => 'Draft not found'], 404);
                }

                // Get data from draft
                $data = [
                    'title' => $draft->getTitle(),
                    'description' => $draft->getDescription(),
                    'start' => $draft->getStart() ? $draft->getStart()->format(DATE_ATOM) : null,
                    'end' => $draft->getEnd() ? $draft->getEnd()->format(DATE_ATOM) : null,
                    'status' => $draft->getStatus(),
                    'resource' => $draft->getResourceId(),
                ];

                $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE, $data);
                $this->em->flush();
                return new JsonResponse($this->serializeContent($appointment, $draft));

            case 'unpublish':
                // Remove LIVE
                $live = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);
                if ($live) {
                    $this->em->remove($live);
                    $this->em->flush();
                }
                // Return Draft
                $draft = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
                return new JsonResponse($this->serializeContent($appointment, $draft));

            default:
                return new JsonResponse(['error' => 'Invalid action'], 400);
        }
    }

    // --- Helpers ---

    private function findContent(Appointment $appointment, string $locale, string $stage): ?AppointmentDimensionContent
    {
        return $appointment->getDimensionContents()->filter(function (AppointmentDimensionContent $c) use ($locale, $stage) {
            return $c->getLocale() === $locale && $c->getStage() === $stage;
        })->first() ?: null;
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
        if (array_key_exists('status', $data))
            $content->setStatus($data['status']);

        if (isset($data['start']))
            $content->setStart(new \DateTime($data['start']));
        if (isset($data['end']))
            $content->setEnd(new \DateTime($data['end']));

        if (array_key_exists('resource', $data)) {
            $resId = $data['resource'];
            if ($resId) {
                $resource = $this->em->getRepository(Resource::class)->find($resId);
                $content->setAppointmentResource($resource);
            } else {
                $content->setAppointmentResource(null);
            }
        }

        return $content;
    }

    private function serializeContent(Appointment $appointment, ?AppointmentDimensionContent $content): array
    {
        if (!$content)
            return ['id' => $appointment->getId()];

        // Check if LIVE content exists to determine "published" state
        $isPublished = false;
        $publishedDate = null;

        // This query for "isPublished" might be n+1 if not careful, but for single GET it's fine.
        // For LIST, we optimized to only fetch what we need, but typically LIST shows status of the item being listed.
        // Ideally we check if a LIVE sibling exists.
        $live = $this->findContent($appointment, $content->getLocale(), DimensionContentInterface::STAGE_LIVE);
        if ($live) {
            $isPublished = true;
            $publishedDate = new \DateTime(); // We don't track actual publish date in this entity yet
        }

        return [
            'id' => $appointment->getId(),
            'title' => $content->getTitle(),
            'description' => $content->getDescription(),
            'start' => $content->getStart() ? $content->getStart()->format(DATE_ATOM) : null,
            'end' => $content->getEnd() ? $content->getEnd()->format(DATE_ATOM) : null,
            'status' => $content->getStatus(),
            'resource' => $content->getResourceId(),
            'resourceId' => $content->getResourceId(), // Dual for compatibility
            'publishedState' => $isPublished,
            'published' => $publishedDate ? $publishedDate->format(DATE_ATOM) : null,
        ];
    }
}
