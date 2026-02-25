<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Manuxi\SuluAppointmentBundle\Domain\Event\ResourceCreatedEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\ResourceModifiedEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\ResourceRemovedEvent;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Entity\ResourceDimensionContent;
use Sulu\Bundle\ActivityBundle\Application\Collector\DomainEventCollectorInterface;
use Sulu\Bundle\CategoryBundle\Entity\CategoryRepositoryInterface;
use Sulu\Bundle\MediaBundle\Entity\MediaInterface;
use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Sulu\Bundle\TagBundle\Tag\TagManagerInterface;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;
use Sulu\Content\Domain\Repository\DimensionContentRepositoryInterface;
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
        private DomainEventCollectorInterface $domainEventCollector,
        private CategoryRepositoryInterface $categoryRepository,
        private TagManagerInterface $tagManager
    ) {
    }

    #[Route('/admin/api/appointment-resources', name: 'sulu_appointment.get_resources', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $resources = $this->em->getRepository(Resource::class)->findAll();
        $locale = $request->query->get('locale', 'de');

        return new JsonResponse([
            '_embedded' => [
                'appointment_resources' => array_map(function ($r) use ($locale) {
                    return $this->serializeResource($r, $locale);
                }, $resources),
            ],
            'total' => count($resources),
        ]);
    }

    #[Route('/admin/api/appointment-resources/{id}', name: 'sulu_appointment.get_resource', methods: ['GET'])]
    public function get(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $resource = $this->em->getRepository(Resource::class)->find($id);

        if (!$resource) {
            throw new NotFoundHttpException('Resource not found');
        }

        return new JsonResponse($this->serializeResource($resource, $request->query->get('locale', 'en')));
    }

    #[Route('/admin/api/appointment-resources', name: 'sulu_appointment.post_resource', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'add');

        $data = json_decode($request->getContent(), true);

        $resource = new Resource();
        $this->em->persist($resource);

        $dimensionContent = $this->getOrCreateDimensionContent($resource, $request->query->get('locale', 'en'));

        $this->mapDataToResource($resource, $dimensionContent, $data);

        if ($resource->isDefault()) {
            $this->clearOtherDefaults(null);
        }

        $this->domainEventCollector->collect(new ResourceCreatedEvent($resource));
        $this->em->flush();

        return new JsonResponse($this->serializeResource($resource, $request->query->get('locale')), 201);
    }

    #[Route('/admin/api/appointment-resources/{id}', name: 'sulu_appointment.put_resource', methods: ['PUT'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'edit');

        $resource = $this->em->getRepository(Resource::class)->find($id);

        if (!$resource) {
            throw new NotFoundHttpException('Resource not found');
        }

        $data = json_decode($request->getContent(), true);

        $dimensionContent = $this->getOrCreateDimensionContent($resource, $request->query->get('locale', 'en'));

        $this->createVersionSnapshot($resource, $dimensionContent);
        $this->mapDataToResource($resource, $dimensionContent, $data);

        if ($resource->isDefault()) {
            $this->clearOtherDefaults($resource->getId());
        }

        $this->domainEventCollector->collect(new ResourceModifiedEvent($resource));
        $this->em->flush();

        return new JsonResponse($this->serializeResource($resource, $request->query->get('locale')));
    }

    #[Route('/admin/api/appointment-resources/{id}', name: 'sulu_appointment.delete_resource', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'delete');

        $resource = $this->em->getRepository(Resource::class)->find($id);

        if (!$resource) {
            throw new NotFoundHttpException('Resource not found');
        }

        $this->domainEventCollector->collect(new ResourceRemovedEvent($resource));
        $this->em->remove($resource);
        $this->em->flush();

        return new JsonResponse(null, 204);
    }

    #[Route(
        path: '/admin/api/appointment-resources/{id}/versions.{_format}',
        name: 'sulu_appointment.get_resource_versions',
        options: ['expose' => true],
        defaults: ['_format' => 'json'],
        methods: ['GET']
    )]
    public function getVersions(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $locale = $request->query->get('locale', 'de');
        $resource = $this->em->getRepository(Resource::class)->find($id);

        if (!$resource) {
            throw new NotFoundHttpException('Resource not found.');
        }

        $versions = $resource->getDimensionContents()->filter(
            fn(ResourceDimensionContent $c) => $c->getLocale() === $locale
            && $c->getStage() === DimensionContentInterface::STAGE_DRAFT
            && $c->getVersion() > 0
        );

        $data = [];
        foreach ($versions as $v) {
            $data[] = [
                'id' => $resource->getId(),
                'title' => $v->getTitle(),
                'version' => $v->getVersion(),
            ];
        }

        usort($data, fn($a, $b) => $b['version'] <=> $a['version']);

        return new JsonResponse([
            '_embedded' => ['appointment_resources_versions' => $data],
            'total' => \count($data),
            'page' => 1,
            'pages' => 1,
            'limit' => 50,
        ]);
    }

    private function createVersionSnapshot(Resource $resource, DimensionContentInterface $currentContent): void
    {
        if (!$currentContent instanceof ResourceDimensionContent) {
            return;
        }

        if ($currentContent->getTitle() === null) {
            return;
        }

        $snapshot = new ResourceDimensionContent($resource);
        $snapshot->setLocale($currentContent->getLocale());
        $snapshot->setStage(DimensionContentInterface::STAGE_DRAFT);
        $snapshot->setVersion(\time());
        $snapshot->copyAttributesFrom($currentContent);
        $resource->addDimensionContent($snapshot);
        $this->em->persist($snapshot);
    }

    private function clearOtherDefaults(?string $excludeId): void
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
        return $this->serializeResource($resource, 'en');
    }

    private function serializeResource(Resource $resource, ?string $locale): array
    {
        $dimensionContent = $this->getOrCreateDimensionContent($resource, $locale ?? 'de');

        $title = $dimensionContent && method_exists($dimensionContent, 'getTitle') ? $dimensionContent->getTitle() : '';

        if (empty($title)) {
            foreach ($resource->getDimensionContents() as $dc) {
                if ($dc->getStage() === DimensionContentInterface::STAGE_DRAFT && method_exists($dc, 'getTitle') && !empty($dc->getTitle())) {
                    $dimensionContent = $dc;
                    $title = $dc->getTitle();
                    break;
                }
            }
        }

        $description = $dimensionContent && method_exists($dimensionContent, 'getDescription') ? $dimensionContent->getDescription() : null;
        $image = $dimensionContent && method_exists($dimensionContent, 'getImage') ? $dimensionContent->getImage() : null;

        $icon = $resource->getIcon();
        $display = $icon
            ? $icon . ' ' . $title
            : $title;

        $imageData = null;
        if ($image) {
            $mediaId = $image->getId();
            try {
                $apiMedia = $this->mediaManager->getById($mediaId, $locale ?? 'en');
                $apiThumbnails = $apiMedia->getThumbnails();
                $imageData = [
                    'id' => $apiMedia->getId(),
                    'url' => $apiMedia->getUrl(),
                    'adminUrl' => $apiMedia->getAdminUrl(),
                    'name' => $apiMedia->getName(),
                    'mimeType' => $apiMedia->getMimeType(),
                    'size' => $apiMedia->getSize(),
                    'thumbnails' => empty($apiThumbnails) ? null : $apiThumbnails,
                ];
            } catch (\Exception $e) {
                $imageData = ['id' => $mediaId];
            }
        }

        $creatorUser = method_exists($dimensionContent, 'getCreator') ? $dimensionContent->getCreator() : null;
        $changerUser = method_exists($dimensionContent, 'getChanger') ? $dimensionContent->getChanger() : null;
        $creatorName = '';
        if ($creatorUser && $creatorUser->getContact()) {
            $creatorName = trim($creatorUser->getContact()->getFirstName() . ' ' . $creatorUser->getContact()->getLastName());
        }
        $changerName = '';
        if ($changerUser && $changerUser->getContact()) {
            $changerName = trim($changerUser->getContact()->getFirstName() . ' ' . $changerUser->getContact()->getLastName());
        }

        return [
            'id' => $resource->getId(),
            'title' => $title,
            'display' => $display,
            'type' => $resource->getType(),
            'color' => $resource->getColor(),
            'icon' => $icon,
            'image' => $imageData,
            'thumbnails' => $imageData['thumbnails'] ?? null,
            'description' => $description,
            'active' => $resource->isActive(),
            'isDefault' => $resource->isDefault(),
            'capacity' => $resource->getCapacity(),
            'building' => $resource->getBuilding(),
            'features' => $resource->getFeatures(),
            'excerpt' => $dimensionContent->getExcerptData(),
            'excerptCategories' => $dimensionContent->getExcerptCategoryIds(),
            'excerptTags' => $dimensionContent->getExcerptTagNames(),
            'created' => method_exists($dimensionContent, 'getCreated') && $dimensionContent->getCreated() ? $dimensionContent->getCreated()->format(DATE_ATOM) : null,
            'creator' => $creatorUser ? $creatorUser->getId() : null,
            'creatorName' => $creatorName ?: null,
            'changed' => method_exists($dimensionContent, 'getChanged') && $dimensionContent->getChanged() ? $dimensionContent->getChanged()->format(DATE_ATOM) : null,
            'changer' => $changerUser ? $changerUser->getId() : null,
            'changerName' => $changerName ?: null,
        ];

    }

    private function mapDataToResource(Resource $resource, DimensionContentInterface $dimensionContent, array $data): void
    {
        if (array_key_exists('title', $data) && method_exists($dimensionContent, 'setTitle')) {
            $dimensionContent->setTitle($data['title']);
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
            $this->handleImage($dimensionContent, $data['image']);
        }
        if (array_key_exists('description', $data) && method_exists($dimensionContent, 'setDescription')) {
            $dimensionContent->setDescription($data['description']);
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

        // Excerpt
        if (array_key_exists('excerpt', $data) && is_array($data['excerpt'])) {
            $dimensionContent->setExcerptData($data['excerpt']);
        }

        // Taxonomy: Categories
        if (array_key_exists('excerptCategories', $data) && is_array($data['excerptCategories'])) {
            $categories = $this->categoryRepository->findCategoriesByIds($data['excerptCategories']);
            $dimensionContent->setExcerptCategories($categories);
        }

        // Taxonomy: Tags
        if (array_key_exists('excerptTags', $data) && is_array($data['excerptTags'])) {
            $tags = [];
            foreach ($data['excerptTags'] as $tagName) {
                $tags[] = $this->tagManager->findOrCreateByName($tagName);
            }
            $dimensionContent->setExcerptTags($tags);
        }
    }

    private function handleImage(DimensionContentInterface $dimensionContent, mixed $imageData): void
    {
        if (!method_exists($dimensionContent, 'setImage')) {
            return;
        }

        if (empty($imageData)) {
            $dimensionContent->setImage(null);
            return;
        }

        $mediaId = null;
        if (is_array($imageData) && isset($imageData['id'])) {
            $mediaId = (int) $imageData['id'];
        } elseif (is_numeric($imageData)) {
            $mediaId = (int) $imageData;
        }

        if (!$mediaId) {
            $dimensionContent->setImage(null);
            return;
        }

        $media = $this->em->getReference(MediaInterface::class, $mediaId);
        $dimensionContent->setImage($media);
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

    private function getOrCreateDimensionContent(Resource $resource, string $locale): DimensionContentInterface
    {
        foreach ($resource->getDimensionContents() as $dc) {
            if (
                $dc->getLocale() === $locale
                && $dc->getStage() === DimensionContentInterface::STAGE_DRAFT
                && $dc->getVersion() === DimensionContentInterface::CURRENT_VERSION
            ) {
                return $dc;
            }
        }

        $dimensionContent = $resource->createDimensionContent();
        $dimensionContent->setLocale($locale);
        $dimensionContent->setStage(DimensionContentInterface::STAGE_DRAFT);
        $resource->addDimensionContent($dimensionContent);
        $this->em->persist($dimensionContent);

        return $dimensionContent;
    }
}