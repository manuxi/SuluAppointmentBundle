<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Entity;

class AppointmentStatusLog
{
    private ?int $id = null;

    private Appointment $appointment;

    private string $previousStatus;

    private string $newStatus;

    private \DateTimeImmutable $changedAt;

    private ?int $changedById = null;

    private ?string $changedByName = null;

    public function __construct(
        Appointment $appointment,
        string $previousStatus,
        string $newStatus,
        ?int $changedById = null,
        ?string $changedByName = null
    ) {
        $this->appointment = $appointment;
        $this->previousStatus = $previousStatus;
        $this->newStatus = $newStatus;
        $this->changedAt = new \DateTimeImmutable();
        $this->changedById = $changedById;
        $this->changedByName = $changedByName;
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

    public function getChangedById(): ?int
    {
        return $this->changedById;
    }

    public function getChangedByName(): ?string
    {
        return $this->changedByName;
    }
}