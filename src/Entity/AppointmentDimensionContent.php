<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Entity;

use Sulu\Bundle\ContactBundle\Entity\ContactInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;
use Sulu\Content\Domain\Model\DimensionContentTrait;

class AppointmentDimensionContent implements DimensionContentInterface
{
    use DimensionContentTrait;

    protected ?int $id = null;

    protected Appointment $appointment;

    protected ?string $title = null;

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

    public function getResourceId(): ?int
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

    public static function getTemplateType(): string
    {
        return Appointment::TEMPLATE_TYPE;
    }

    public static function getResourceKey(): string
    {
        return Appointment::RESOURCE_KEY;
    }
}