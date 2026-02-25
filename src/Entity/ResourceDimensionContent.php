<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Entity;

use JMS\Serializer\Annotation as Serializer;
use Sulu\Bundle\MediaBundle\Entity\MediaInterface;
use Sulu\Content\Domain\Model\AuditableInterface;
use Sulu\Content\Domain\Model\AuditableTrait;
use Sulu\Content\Domain\Model\ContentRichEntityInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;
use Sulu\Content\Domain\Model\DimensionContentTrait;
use Sulu\Content\Domain\Model\ExcerptInterface;
use Sulu\Content\Domain\Model\ExcerptTrait;
use Sulu\Content\Domain\Model\RoutableInterface;
use Sulu\Content\Domain\Model\RoutableTrait;
use Sulu\Content\Domain\Model\SeoInterface;
use Sulu\Content\Domain\Model\SeoTrait;
use Sulu\Content\Domain\Model\TaxonomyInterface;
use Sulu\Content\Domain\Model\TaxonomyTrait;
use Sulu\Content\Domain\Model\TemplateInterface;
use Sulu\Content\Domain\Model\TemplateTrait;
use Sulu\Content\Domain\Model\WorkflowInterface;
use Sulu\Content\Domain\Model\WorkflowTrait;
use Symfony\Component\Serializer\Attribute\Ignore;

/**
 * @implements DimensionContentInterface<Resource>
 */
class ResourceDimensionContent implements DimensionContentInterface, ExcerptInterface, TaxonomyInterface, SeoInterface, RoutableInterface, WorkflowInterface, AuditableInterface, TemplateInterface
{
    use DimensionContentTrait;
    use ExcerptTrait;
    use TaxonomyTrait;
    use RoutableTrait;
    use SeoTrait;
    use WorkflowTrait;
    use AuditableTrait;
    use TemplateTrait {
        TemplateTrait::setTemplateData as parentSetTemplateData;
    }

    protected ?int $id = null;

    #[Ignore]
    protected Resource $resource;

    protected ?string $title = null;
    protected ?string $description = null;
    protected ?MediaInterface $image = null;

    public function __construct(Resource $resource)
    {
        $this->resource = $resource;
        $this->created = new \DateTimeImmutable();
        $this->changed = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getResource(): ContentRichEntityInterface
    {
        return $this->resource;
    }

    public function getAppointmentResource(): Resource
    {
        return $this->resource;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    #[Serializer\Groups(['default', 'admin', 'resources', 'resource_details'])]
    public function getImage(): ?MediaInterface
    {
        return $this->image;
    }

    public function setImage(?MediaInterface $image): self
    {
        $this->image = $image;
        return $this;
    }

    public function getImageData(): ?array
    {
        if (!$this->image) {
            return null;
        }

        return ['id' => $this->image->getId()];
    }

    public function copyAttributesFrom(DimensionContentInterface $dimensionContent): void
    {
        if (!$dimensionContent instanceof self) {
            return;
        }

        $this->title = $dimensionContent->title;
        $this->description = $dimensionContent->description;
        $this->image = $dimensionContent->image;

        $this->setExcerptData($dimensionContent->getExcerptData());
        $this->setExcerptCategories($dimensionContent->getExcerptCategories());
        $this->setExcerptTags($dimensionContent->getExcerptTags());

        $this->workflowPlace = $dimensionContent->workflowPlace;
        $this->workflowPublished = $dimensionContent->workflowPublished;
    }

    public function setTemplateData(array $templateData): void
    {
        $this->parentSetTemplateData($templateData);
    }

    public static function getTemplateType(): string
    {
        return Resource::TEMPLATE_TYPE;
    }



    public static function getResourceKey(): string
    {
        return Resource::RESOURCE_KEY;
    }
}
