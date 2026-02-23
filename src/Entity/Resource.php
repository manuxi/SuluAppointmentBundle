<?php

namespace Manuxi\SuluAppointmentBundle\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use JMS\Serializer\Annotation as Serializer;
use Sulu\Bundle\MediaBundle\Entity\MediaInterface;
use Sulu\Content\Domain\Model\ContentRichEntityInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;
use Symfony\Component\Uid\Uuid;

class Resource implements ContentRichEntityInterface
{
    public const RESOURCE_KEY = 'appointment_resources';
    public const LIST_KEY = 'resources';
    public const FORM_KEY = 'resource_details';
    public const SECURITY_CONTEXT = 'sulu.appointments.resources';
    public const TEMPLATE_TYPE = 'resource';

    private ?string $id = null;

    private string $type = 'doctor';
    private string $color = '#3788d8';
    private ?string $icon = null;
    private bool $active = true;
    private bool $isDefault = false;

    private ?int $capacity = null;
    private ?string $building = null;
    private ?array $features = [];

    /**
     * @var Collection<int, DimensionContentInterface>
     */
    #[Serializer\Exclude]
    private Collection $dimensionContents;

    public function __construct()
    {
        $this->id = Uuid::v4()->toString();
        $this->dimensionContents = new ArrayCollection();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    // Locale-specific getters proxying the default representation (rarely used except for basic forms)
    /**
     * @return DimensionContentInterface[]
     */
    public function cloneDimensionContentsTo(ContentRichEntityInterface $resource): void
    {
        if (!$resource instanceof self) {
            return;
        }

        foreach ($this->dimensionContents as $dimensionContent) {
            $clonedDimensionContent = clone $dimensionContent;
            $resource->addDimensionContent($clonedDimensionContent);
        }
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function setColor(string $color): self
    {
        $this->color = $color;
        return $this;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function setIcon(?string $icon): self
    {
        $this->icon = $icon;
        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): self
    {
        $this->active = $active;
        return $this;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function setIsDefault(bool $isDefault): self
    {
        $this->isDefault = $isDefault;
        return $this;
    }

    public function getCapacity(): ?int
    {
        return $this->capacity;
    }

    public function setCapacity(?int $capacity): self
    {
        $this->capacity = $capacity;
        return $this;
    }

    public function getBuilding(): ?string
    {
        return $this->building;
    }

    public function setBuilding(?string $building): self
    {
        $this->building = $building;
        return $this;
    }

    public function getFeatures(): ?array
    {
        return $this->features;
    }

    public function setFeatures(?array $features): self
    {
        $this->features = $features;
        return $this;
    }

    public function addDimensionContent(DimensionContentInterface $dimensionContent): void
    {
        $this->dimensionContents->add($dimensionContent);
    }

    public function removeDimensionContent(DimensionContentInterface $dimensionContent): void
    {
        $this->dimensionContents->removeElement($dimensionContent);
    }

    /**
     * @return Collection<int, DimensionContentInterface>
     */
    public function getDimensionContents(): Collection
    {
        return $this->dimensionContents;
    }

    public function createDimensionContent(): DimensionContentInterface
    {
        return new ResourceDimensionContent($this);
    }
}