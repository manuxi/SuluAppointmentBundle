<?php

namespace Manuxi\SuluAppointmentBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

class ResourceController
{
    public function __construct(
        private EntityManagerInterface $em,
        private SecurityCheckerInterface $securityChecker
    ) {
    }

    #[Route('/admin/api/appointment-resources', name: 'sulu_appointment.get_resources', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $resources = $this->em->getRepository(Resource::class)->findAll();

        return new JsonResponse([
            '_embedded' => [
                'appointment_resources' => array_map([$this, 'serializeResource'], $resources),
            ],
            'total' => count($resources),
        ]);
    }

    #[Route('/admin/api/appointment-resources/{id}', name: 'sulu_appointment.get_resource', methods: ['GET'])]
    public function get(int $id): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $resource = $this->em->getRepository(Resource::class)->find($id);

        if (!$resource) {
            throw new NotFoundHttpException('Resource not found');
        }

        return new JsonResponse($this->serializeResource($resource));
    }

    #[Route('/admin/api/appointment-resources', name: 'sulu_appointment.post_resource', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'add');

        $data = json_decode($request->getContent(), true);

        $resource = new Resource();
        $this->mapDataToResource($resource, $data);

        if ($resource->isDefault()) {
            $this->clearOtherDefaults(null);
        }

        $this->em->persist($resource);
        $this->em->flush();

        return new JsonResponse($this->serializeResource($resource), 201);
    }

    #[Route('/admin/api/appointment-resources/{id}', name: 'sulu_appointment.put_resource', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'edit');

        $resource = $this->em->getRepository(Resource::class)->find($id);

        if (!$resource) {
            throw new NotFoundHttpException('Resource not found');
        }

        $data = json_decode($request->getContent(), true);
        $this->mapDataToResource($resource, $data);

        if ($resource->isDefault()) {
            $this->clearOtherDefaults($resource->getId());
        }

        $this->em->flush();

        return new JsonResponse($this->serializeResource($resource));
    }

    #[Route('/admin/api/appointment-resources/{id}', name: 'sulu_appointment.delete_resource', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'delete');

        $resource = $this->em->getRepository(Resource::class)->find($id);

        if (!$resource) {
            throw new NotFoundHttpException('Resource not found');
        }

        $this->em->remove($resource);
        $this->em->flush();

        return new JsonResponse(null, 204);
    }

    private function clearOtherDefaults(?int $excludeId): void
    {
        $qb = $this->em->createQueryBuilder()
            ->update(Resource::class, 'r')
            ->set('r.isDefault', ':false')
            ->setParameter('false', false);

        if ($excludeId) {
            $qb->where('r.id != :id')->setParameter('id', $excludeId);
        }

        $qb->getQuery()->execute();
    }

    private function serializeResource(Resource $resource): array
    {
        return [
            'id' => $resource->getId(),
            'title' => $resource->getTitle(),
            'type' => $resource->getType(),
            'color' => $resource->getColor(),
            'description' => $resource->getDescription(),
            'active' => $resource->isActive(),
            'isDefault' => $resource->isDefault(),
        ];
    }

    private function mapDataToResource(Resource $resource, array $data): void
    {
        if (array_key_exists('title', $data))
            $resource->setTitle($data['title']);
        if (array_key_exists('type', $data))
            $resource->setType($data['type']);
        if (array_key_exists('color', $data))
            $resource->setColor($data['color']);
        if (array_key_exists('description', $data))
            $resource->setDescription($data['description']);
        if (array_key_exists('active', $data))
            $resource->setActive((bool)$data['active']);
        if (array_key_exists('isDefault', $data))
            $resource->setIsDefault((bool)$data['isDefault']);
    }
}