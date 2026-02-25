<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Entity;

class AppointmentStatusLog
{
    private ?int $id = null;

    private Appointment $appointment;

    private ?SubAppointment $subAppointment;

    private string $previousStatus;

    private string $newStatus;

    private \DateTimeImmutable $changedAt;

    private ?int $changedById = null;

    private ?string $changedByName = null;

    public function __construct(
        Appointment $appointment,
        string $previousStatus,
        string $newStatus,
        ?SubAppointment $subAppointment = null,
        ?int $changedById = null,
        ?string $changedByName = null,
        ?\DateTimeImmutable $changedAt = null,
    ) {
        $this->appointment = $appointment;
        $this->subAppointment = $subAppointment;
        $this->previousStatus = $previousStatus;
        $this->newStatus = $newStatus;
        $this->changedById = $changedById;
        $this->changedByName = $changedByName;
        $this->changedAt = $changedAt ?? new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAppointment(): Appointment
    {
        return $this->appointment;
    }

    public function getPreviousStatus(): string
    {
        return $this->previousStatus;
    }

    public function getNewStatus(): string
    {
        return $this->newStatus;
    }

    public function getChangedAt(): \DateTimeImmutable
    {
        return $this->changedAt;
    }

    public function getSubAppointment(): ?SubAppointment
    {
        return $this->subAppointment;
    }

    public function getChangedById(): ?int
    {
        return $this->changedById;
    }

    public function getChangedByName(): ?string
    {
        return $this->changedByName;
    }
}