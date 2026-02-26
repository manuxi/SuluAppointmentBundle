<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Entity;

use Sulu\Bundle\ContactBundle\Entity\ContactInterface;
use Sulu\Content\Domain\Model\AuditableInterface;
use Sulu\Content\Domain\Model\AuditableTrait;
use Sulu\Content\Domain\Model\DimensionContentInterface;
use Sulu\Content\Domain\Model\DimensionContentTrait;
use Sulu\Content\Domain\Model\ExcerptInterface;
use Sulu\Content\Domain\Model\ExcerptTrait;
use Sulu\Content\Domain\Model\TaxonomyInterface;
use Sulu\Content\Domain\Model\TaxonomyTrait;
use Sulu\Content\Domain\Model\TemplateInterface;
use Sulu\Content\Domain\Model\TemplateTrait;
use Sulu\Content\Domain\Model\WorkflowInterface;
use Sulu\Content\Domain\Model\WorkflowTrait;

class AppointmentDimensionContent implements DimensionContentInterface, ExcerptInterface, TaxonomyInterface, WorkflowInterface, AuditableInterface, TemplateInterface
{
    use DimensionContentTrait;
    use ExcerptTrait;
    use TaxonomyTrait;
    use WorkflowTrait;
    use AuditableTrait;
    use TemplateTrait {
        TemplateTrait::setTemplateData as parentSetTemplateData;
    }

    protected ?int $id = null;

    protected Appointment $appointment;

    protected ?string $title = null;

    protected ?string $type = null;

    protected ?string $description = null;

    protected ?string $notes = null;

    protected ?\DateTimeInterface $start = null;

    protected ?\DateTimeInterface $end = null;

    protected ?\DateTimeInterface $arrivedAt = null;

    protected ?string $status = 'scheduled';

    protected ?Resource $resource = null;

    protected ?string $customerName = null;

    protected ?string $customerEmail = null;

    protected ?string $customerPhone = null;

    protected ?ContactInterface $suluContact = null;

    public function __construct(Appointment $appointment)
    {
        $this->appointment = $appointment;
        $this->created = new \DateTimeImmutable();
        $this->changed = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getResource(): Appointment
    {
        return $this->appointment;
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

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;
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

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): self
    {
        $this->notes = $notes;
        return $this;
    }

    public function getStart(): ?\DateTimeInterface
    {
        return $this->start;
    }

    public function setStart(?\DateTimeInterface $start): self
    {
        $this->start = $start;
        return $this;
    }

    public function getEnd(): ?\DateTimeInterface
    {
        return $this->end;
    }

    public function setEnd(?\DateTimeInterface $end): self
    {
        $this->end = $end;
        return $this;
    }

    public function getArrivedAt(): ?\DateTimeInterface
    {
        return $this->arrivedAt;
    }

    public function setArrivedAt(?\DateTimeInterface $arrivedAt): self
    {
        $this->arrivedAt = $arrivedAt;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getAppointmentResource(): ?Resource
    {
        return $this->resource;
    }

    public function setAppointmentResource(?Resource $resource): self
    {
        $this->resource = $resource;
        return $this;
    }

    public function getResourceId(): ?string
    {
        return $this->resource ? $this->resource->getId() : null;
    }

    public function getCustomerName(): ?string
    {
        return $this->customerName;
    }

    public function setCustomerName(?string $customerName): self
    {
        $this->customerName = $customerName;
        return $this;
    }

    public function getCustomerEmail(): ?string
    {
        return $this->customerEmail;
    }

    public function setCustomerEmail(?string $customerEmail): self
    {
        $this->customerEmail = $customerEmail;
        return $this;
    }

    public function getCustomerPhone(): ?string
    {
        return $this->customerPhone;
    }

    public function setCustomerPhone(?string $customerPhone): self
    {
        $this->customerPhone = $customerPhone;
        return $this;
    }

    public function getSuluContact(): ?ContactInterface
    {
        return $this->suluContact;
    }

    public function setSuluContact(?ContactInterface $suluContact): self
    {
        $this->suluContact = $suluContact;
        return $this;
    }

    public function copyAttributesFrom(DimensionContentInterface $dimensionContent): void
    {
        if (!$dimensionContent instanceof self) {
            return;
        }

        $this->title = $dimensionContent->title;
        $this->type = $dimensionContent->type;
        $this->description = $dimensionContent->description;
        $this->notes = $dimensionContent->notes;
        $this->start = $dimensionContent->start;
        $this->end = $dimensionContent->end;
        $this->arrivedAt = $dimensionContent->arrivedAt;
        $this->status = $dimensionContent->status;
        $this->resource = $dimensionContent->resource;
        $this->customerName = $dimensionContent->customerName;
        $this->customerEmail = $dimensionContent->customerEmail;
        $this->customerPhone = $dimensionContent->customerPhone;
        $this->suluContact = $dimensionContent->suluContact;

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
        return Appointment::TEMPLATE_TYPE;
    }



    public static function getResourceKey(): string
    {
        return Appointment::RESOURCE_KEY;
    }
}