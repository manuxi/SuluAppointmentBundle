<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Domain\Event;

class AppointmentRemovedEvent extends AbstractAppointmentEvent
{
    public function getEventType(): string
    {
        return 'removed';
    }
}
