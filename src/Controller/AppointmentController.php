<?php

namespace Manuxi\SuluAppointmentBundle\Controller;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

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
        $this->securityChecker->checkPermission(
            'sulu.appointments.appointments',
            'view'
        );

        $locale = $request->query->get('locale', 'de');
        $date = $request->query->get('date'); // For day filtering

        // If date is provided, filter by that specific day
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
            /** @var AppointmentDimensionContent|null $content */
            $content = $appointment->getDimensionContents()->filter(function (AppointmentDimensionContent $c) use ($locale) {
                return $c->getLocale() === $locale && $c->getStage() === DimensionContentInterface::STAGE_LIVE;
            })->first();

            if (!$content) {
                continue;
            }

            $data[] = [
                'id' => $appointment->getId(),
                'resourceId' => $content->getResourceId(),
                'title' => $content->getTitle(),
                'description' => $content->getDescription(),
                'start' => $content->getStart() ? $content->getStart()->format(DATE_ATOM) : null,
                'end' => $content->getEnd() ? $content->getEnd()->format(DATE_ATOM) : null,
                'status' => $content->getStatus(),
            ];
        }

        return new JsonResponse([
            '_embedded' => [
                'appointments' => $data,
            ],
            'total' => count($data),
        ]);
    }

    #[Route('/admin/api/appointments/{id}', name: 'sulu_appointment.get_appointment', methods: ['GET'])]
    public function getAppointment(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission(
            'sulu.appointments.appointments',
            'view'
        );

        $locale = $request->query->get('locale', 'de');
        $appointment = $this->repository->findOneByUuid($id);

        if (!$appointment) {
            return new JsonResponse(['error' => 'Appointment not found'], 404);
        }

        $content = $appointment->getDimensionContents()->filter(function (AppointmentDimensionContent $c) use ($locale) {
            return $c->getLocale() === $locale && $c->getStage() === DimensionContentInterface::STAGE_LIVE;
        })->first();

        if (!$content) {
            return new JsonResponse(['error' => 'Content not found for locale'], 404);
        }

        return new JsonResponse([
            'id' => $appointment->getId(),
            'title' => $content->getTitle(),
            'description' => $content->getDescription(),
            'start' => $content->getStart() ? $content->getStart()->format(DATE_ATOM) : null,
            'end' => $content->getEnd() ? $content->getEnd()->format(DATE_ATOM) : null,
            'status' => $content->getStatus(),
            'resourceId' => $content->getResourceId(),
        ]);
    }

    #[Route('/admin/api/appointments', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission(
            'sulu.appointments.appointments',
            'add'
        );

        $data = json_decode($request->getContent(), true);
        $locale = $request->query->get('locale', 'de');

        $appointment = new Appointment();

        // Create Content for LIVE stage
        $content = new AppointmentDimensionContent($appointment);
        $content->setLocale($locale);
        $content->setStage(DimensionContentInterface::STAGE_LIVE);
        $content->setTitle($data['title'] ?? 'Neuer Termin');

        if (isset($data['start'])) {
            $content->setStart(new \DateTime($data['start']));
        }
        if (isset($data['end'])) {
            $content->setEnd(new \DateTime($data['end']));
        }
        if (isset($data['status'])) {
            $content->setStatus($data['status']);
        }
        if (isset($data['description'])) {
            $content->setDescription($data['description']);
        }

        // Resource is optional
        if (isset($data['resource']) && $data['resource']) {
            $resource = $this->em->getRepository(Resource::class)->find($data['resource']);
            if ($resource) {
                $content->setAppointmentResource($resource);

                // Collision check only if resource is set
                if ($content->getStart() && $content->getEnd()) {
                    if ($this->repository->hasCollision($resource->getId(), $content->getStart(), $content->getEnd())) {
                        return new JsonResponse(['error' => 'Collision detected'], 409);
                    }
                }
            }
        }

        $appointment->addDimensionContent($content);

        $this->em->persist($appointment);
        $this->em->persist($content);
        $this->em->flush();

        return new JsonResponse([
            'id' => $appointment->getId(),
            'title' => $content->getTitle(),
        ], 201);
    }

    #[Route('/admin/api/appointments/{id}', methods: ['PUT'])]
    public function update(
        string $id,
        Request $request
    ): JsonResponse {
        $this->securityChecker->checkPermission(
            'sulu.appointments.appointments',
            'edit'
        );

        $appointment = $this->repository->findOneByUuid($id);
        if (!$appointment) {
            return new JsonResponse(['error' => 'Appointment not found'], 404);
        }

        $locale = $request->query->get('locale', 'en');
        $data = json_decode($request->getContent(), true);

        // Find existing content or create new for this locale
        $content = $appointment->getDimensionContents()->filter(function ($c) use ($locale) {
            return $c->getLocale() === $locale && $c->getStage() === DimensionContentInterface::STAGE_LIVE;
        })->first();

        if (!$content) {
            $content = new AppointmentDimensionContent($appointment);
            $content->setLocale($locale);
            $content->setStage(DimensionContentInterface::STAGE_LIVE);
            $appointment->addDimensionContent($content);
            $this->em->persist($content);
        }

        $start = isset($data['start']) ? new \DateTime($data['start']) : $content->getStart();
        $end = isset($data['end']) ? new \DateTime($data['end']) : $content->getEnd();

        $resourceId = isset($data['resource'])
            ? (int) $data['resource']
            : $content->getResourceId();

        // Check for collision
        if (
            $this->repository->hasCollision(
                $resourceId,
                $start,
                $end,
                $appointment->getId()
            )
        ) {
            return new JsonResponse(['error' => 'Collision detected'], 409);
        }

        $content->setStart($start);
        $content->setEnd($end);

        if (isset($data['title']))
            $content->setTitle($data['title']);

        if (isset($data['resource'])) {
            $resource = $this->em->getRepository(Resource::class)->find($data['resource']);
            if ($resource) {
                $content->setAppointmentResource($resource);
            }
        }

        if (isset($data['status']))
            $content->setStatus($data['status']);
        if (isset($data['description']))
            $content->setDescription($data['description']);

        $this->em->flush();

        return new JsonResponse(['status' => 'ok']);
    }
}
