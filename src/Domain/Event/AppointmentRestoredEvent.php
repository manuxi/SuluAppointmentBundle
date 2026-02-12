<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Domain\Event;

class AppointmentRestoredEvent extends AbstractAppointmentEvent
{
    public function getEventType(): string
    {
        return 'restored';
    }
}
