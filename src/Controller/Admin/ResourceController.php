<?php

namespace Manuxi\SuluAppointmentBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;

class ResourceController
{
    public function __construct(
        private EntityManagerInterface $em,
        private SecurityCheckerInterface $securityChecker
    ) {
    }

    #[Route('/admin/api/appointment-resources', name: 'sulu_appointment.get_resources', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $this->securityChecker->checkPermission(
            'sulu.appointments.appointments',
            'view'
        );

        $resources = $this->em
            ->getRepository(Resource::class)
            ->findAll();

        return new JsonResponse([
            '_embedded' => [
                'appointment_resources' => array_map(
                    fn($r) => $this->serializeResource($r),
                    $resources
                ),
            ],
            'total' => count($resources),
        ]);
    }

    #[Route('/admin/api/appointment-resources/{id}', name: 'sulu_appointment.get_resource', methods: ['GET'])]
    public function get(int $id): JsonResponse
    {
        $this->securityChecker->checkPermission(
            'sulu.appointments.appointments',
            'view'
        );

        $resource = $this->em->getRepository(Resource::class)->find($id);

        if (!$resource) {
            throw new NotFoundHttpException('Resource not found');
        }

        return new JsonResponse($this->serializeResource($resource));
    }

    #[Route('/admin/api/appointment-resources', name: 'sulu_appointment.post_resource', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission(
            'sulu.appointments.appointments',
            'add'
        );

        $data = json_decode($request->getContent(), true);

        $resource = new Resource();
        $this->mapDataToResource($data, $resource);

        $this->em->persist($resource);
        $this->em->flush();

        return new JsonResponse($this->serializeResource($resource), Response::HTTP_CREATED);
    }

    #[Route('/admin/api/appointment-resources/{id}', name: 'sulu_appointment.put_resource', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission(
            'sulu.appointments.appointments',
            'edit'
        );

        $resource = $this->em->getRepository(Resource::class)->find($id);

        if (!$resource) {
            throw new NotFoundHttpException('Resource not found');
        }

        $data = json_decode($request->getContent(), true);
        $this->mapDataToResource($data, $resource);

        $this->em->flush();

        return new JsonResponse($this->serializeResource($resource));
    }

    #[Route('/admin/api/appointment-resources/{id}', name: 'sulu_appointment.delete_resource', methods: ['DELETE'])]
    public function delete(int $id): Response
    {
        $this->securityChecker->checkPermission(
            'sulu.appointments.appointments',
            'delete'
        );

        $resource = $this->em->getRepository(Resource::class)->find($id);

        if (!$resource) {
            throw new NotFoundHttpException('Resource not found');
        }

        $this->em->remove($resource);
        $this->em->flush();

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    private function serializeResource(Resource $resource): array
    {
        return [
            'id' => $resource->getId(),
            'title' => $resource->getTitle(),
            'type' => $resource->getType(),
            'color' => $resource->getColor(),
            'metadata' => $resource->getMetadata(),
            'active' => $resource->isActive(),
        ];
    }

    private function mapDataToResource(array $data, Resource $resource): void
    {
        if (isset($data['title'])) {
            $resource->setTitle($data['title']);
        }
        if (isset($data['type'])) {
            $resource->setType($data['type']);
        }
        if (isset($data['color'])) {
            $resource->setColor($data['color']);
        }
        if (array_key_exists('metadata', $data)) {
            $resource->setMetadata($data['metadata']);
        }
        if (isset($data['active'])) {
            $resource->setActive((bool) $data['active']);
        }
    }
}