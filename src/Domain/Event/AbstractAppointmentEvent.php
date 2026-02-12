<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Domain\Event;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Sulu\Bundle\ActivityBundle\Domain\Event\DomainEvent;

abstract class AbstractAppointmentEvent extends DomainEvent
{
    public function __construct(
        private Appointment $appointment
    ) {
        parent::__construct();
    }

    public function getResourceKey(): string
    {
        return Appointment::RESOURCE_KEY;
    }

    public function getResourceId(): string
    {
        return (string) $this->appointment->getId();
    }

    public function getResourceTitle(): ?string
    {
        $content = $this->appointment->getDimensionContents()->first();
        return $content ? $content->getTitle() : null;
    }

    public function getResourceSecurityContext(): ?string
    {
        return Appointment::SECURITY_CONTEXT;
    }

    public function getAppointment(): Appointment
    {
        return $this->appointment;
    }
}
