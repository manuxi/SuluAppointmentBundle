<?php

namespace Manuxi\SuluAppointmentBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Sulu\Bundle\MediaBundle\Entity\MediaInterface;
use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

class ResourceController
{
    public function __construct(
        private EntityManagerInterface $em,
        private SecurityCheckerInterface $securityChecker,
        private MediaManagerInterface $mediaManager,
    ) {
    }

    #[Route('/admin/api/appointment-resources', name: 'sulu_appointment.get_resources', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $resources = $this->em->getRepository(Resource::class)->findAll();

        return new JsonResponse([
            '_embedded' => [
                'appointment_resources' => array_map([$this, 'resolveToArray'], $resources),
            ],
            'total' => count($resources),
        ]);
    }

    #[Route('/admin/api/appointment-resources/{id}', name: 'sulu_appointment.get_resource', methods: ['GET'])]
    public function get(int $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $resource = $this->em->getRepository(Resource::class)->find($id);

        if (!$resource) {
            throw new NotFoundHttpException('Resource not found');
        }

        return new JsonResponse($this->serializeResource($resource, $request->query->get('locale')));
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

        return new JsonResponse($this->serializeResource($resource, $request->query->get('locale')), 201);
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

        return new JsonResponse($this->serializeResource($resource, $request->query->get('locale')));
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

    private function resolveToArray(Resource $resource): array
    {
        $icon = $resource->getIcon();
        $display = $icon
            ? $icon . ' ' . $resource->getTitle()
            : $resource->getTitle();

        $imageData = null;
        $thumbnails = null;
        if ($resource->getImage()) {
            $mediaId = $resource->getImage()->getId();
            try {
                $apiMedia = $this->mediaManager->getById($mediaId, 'en');
                $imageData = $apiMedia;
                $thumbnails = $apiMedia->getThumbnails();
            } catch (\Exception $e) {
                $imageData = ['id' => $mediaId];
            }
        }

        return [
            'id' => $resource->getId(),
            'title' => $resource->getTitle(),
            'display' => $display,
            'type' => $resource->getType(),
            'color' => $resource->getColor(),
            'icon' => $icon,
            'image' => $imageData,
            'thumbnails' => $thumbnails,
            'description' => $resource->getDescription(),
            'active' => $resource->isActive(),
            'isDefault' => $resource->isDefault(),
            'capacity' => $resource->getCapacity(),
            'building' => $resource->getBuilding(),
            'features' => $resource->getFeatures(),
        ];
    }

    private function serializeResource(Resource $resource, ?string $locale): array
    {
        $icon = $resource->getIcon();
        $display = $icon
            ? $icon . ' ' . $resource->getTitle()
            : $resource->getTitle();

        $imageData = null;
        if ($resource->getImage()) {
            $mediaId = $resource->getImage()->getId();
            try {
                $apiMedia = $this->mediaManager->getById($mediaId, $locale ?? 'en');
                $imageData = [
                    'id' => $apiMedia->getId(),
                    'url' => $apiMedia->getUrl(),
                    'adminUrl' => $apiMedia->getAdminUrl(),
                    'name' => $apiMedia->getName(),
                    'mimeType' => $apiMedia->getMimeType(),
                    'size' => $apiMedia->getSize(),
                    'thumbnails' => $apiMedia->getThumbnails(),
                ];
            } catch (\Exception $e) {
                $imageData = ['id' => $mediaId];
            }
        }

        return [
            'id' => $resource->getId(),
            'title' => $resource->getTitle(),
            'display' => $display,
            'type' => $resource->getType(),
            'color' => $resource->getColor(),
            'icon' => $icon,
            'image' => $imageData,
            'description' => $resource->getDescription(),
            'active' => $resource->isActive(),
            'isDefault' => $resource->isDefault(),
            'capacity' => $resource->getCapacity(),
            'building' => $resource->getBuilding(),
            'features' => $resource->getFeatures(),
        ];

    }

    private function mapDataToResource(Resource $resource, array $data): void
    {
        if (array_key_exists('title', $data)) {
            $resource->setTitle($data['title']);
        }
        if (array_key_exists('type', $data)) {
            $resource->setType($data['type']);
        }
        if (array_key_exists('color', $data)) {
            $resource->setColor($data['color']);
        }
        if (array_key_exists('icon', $data)) {
            $icon = $data['icon'];
            if ($icon !== null && $icon !== '') {
                $icon = $this->sanitizeEmoji($icon);
            }
            $resource->setIcon($icon ?: null);
        }
        if (array_key_exists('image', $data)) {
            $this->handleImage($resource, $data['image']);
        }
        if (array_key_exists('description', $data)) {
            $resource->setDescription($data['description']);
        }
        if (array_key_exists('active', $data)) {
            $resource->setActive((bool) $data['active']);
        }
        if (array_key_exists('isDefault', $data)) {
            $resource->setIsDefault((bool) $data['isDefault']);
        }
        if (array_key_exists('capacity', $data)) {
            $resource->setCapacity($data['capacity'] !== '' ? (int) $data['capacity'] : null);
        }
        if (array_key_exists('building', $data)) {
            $resource->setBuilding($data['building']);
        }
        if (array_key_exists('features', $data)) {
            $resource->setFeatures(is_array($data['features']) ? $data['features'] : null);
        }
    }

    private function handleImage(Resource $resource, mixed $imageData): void
    {
        if (empty($imageData)) {
            $resource->setImage(null);
            return;
        }

        $mediaId = null;
        if (is_array($imageData) && isset($imageData['id'])) {
            $mediaId = (int) $imageData['id'];
        } elseif (is_numeric($imageData)) {
            $mediaId = (int) $imageData;
        }

        if (!$mediaId) {
            $resource->setImage(null);
            return;
        }

        $media = $this->em->getReference(MediaInterface::class, $mediaId);
        $resource->setImage($media);
    }

    /**
     * Strip non-emoji characters, keep only the first emoji.
     */
    private function sanitizeEmoji(string $input): string
    {
        $input = trim($input);

        if ($input === '') {
            return '';
        }

        $emojiPattern = '/[\x{1F600}-\x{1F64F}' . // Emoticons
            '\x{1F300}-\x{1F5FF}' .  // Misc Symbols and Pictographs
            '\x{1F680}-\x{1F6FF}' .  // Transport and Map
            '\x{1F1E0}-\x{1F1FF}' .  // Flags
            '\x{2600}-\x{26FF}' .    // Misc symbols
            '\x{2700}-\x{27BF}' .    // Dingbats
            '\x{FE00}-\x{FE0F}' .    // Variation Selectors
            '\x{1F900}-\x{1F9FF}' .  // Supplemental Symbols
            '\x{1FA00}-\x{1FA6F}' .  // Chess Symbols
            '\x{1FA70}-\x{1FAFF}' .  // Symbols Extended-A
            '\x{200D}' .             // ZWJ
            '\x{20E3}' .             // Combining Enclosing Keycap
            '\x{E0020}-\x{E007F}' .  // Tags
            ']+/u';

        if (preg_match($emojiPattern, $input, $matches)) {
            return mb_substr($matches[0], 0, 10);
        }

        return '';
    }
}