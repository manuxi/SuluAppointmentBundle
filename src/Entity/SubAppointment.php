<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Entity;

class SubAppointment
{
    public const RESOURCE_KEY = 'sub_appointments';

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_WAITING = 'waiting';
    public const STATUS_IN_TREATMENT = 'in_treatment';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_PAUSED = 'paused';

    public const VALID_STATUSES = [
        self::STATUS_SCHEDULED,
        self::STATUS_WAITING,
        self::STATUS_IN_TREATMENT,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
        self::STATUS_PAUSED,
    ];

    private ?int $id = null;

    private Appointment $appointment;

    private Resource $resource;

    private ?\DateTimeInterface $start = null;

    private ?\DateTimeInterface $end = null;

    private string $status = self::STATUS_SCHEDULED;

    private int $sortOrder = 0;

    private ?string $notes = null;

    private \DateTimeImmutable $created;

    private \DateTimeImmutable $changed;

    public function __construct(Appointment $appointment, Resource $resource)
    {
        $this->appointment = $appointment;
        $this->resource = $resource;
        $this->created = new \DateTimeImmutable();
        $this->changed = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAppointment(): Appointment
    {
        return $this->appointment;
    }

    public function setAppointment(Appointment $appointment): self
    {
        $this->appointment = $appointment;
        return $this;
    }

    public function getResource(): Resource
    {
        return $this->resource;
    }

    public function setResource(Resource $resource): self
    {
        $this->resource = $resource;
        return $this;
    }

    public function getResourceId(): ?string
    {
        return $this->resource->getId();
    }

    public function getStart(): ?\DateTimeInterface
    {
        return $this->start;
    }

    public function setStart(?\DateTimeInterface $start): self
    {
        $this->start = $start;
        $this->changed = new \DateTimeImmutable();
        return $this;
    }

    public function getEnd(): ?\DateTimeInterface
    {
        return $this->end;
    }

    public function setEnd(?\DateTimeInterface $end): self
    {
        $this->end = $end;
        $this->changed = new \DateTimeImmutable();
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException(sprintf('Invalid status "%s".', $status));
        }
        $this->status = $status;
        $this->changed = new \DateTimeImmutable();
        return $this;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function setSortOrder(int $sortOrder): self
    {
        $this->sortOrder = $sortOrder;
        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): self
    {
        $this->notes = $notes;
        $this->changed = new \DateTimeImmutable();
        return $this;
    }

    public function getCreated(): \DateTimeImmutable
    {
        return $this->created;
    }

    public function getChanged(): \DateTimeImmutable
    {
        return $this->changed;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }
}