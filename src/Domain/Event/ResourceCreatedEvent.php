<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Domain\Event;

class ResourceCreatedEvent extends AbstractResourceEvent
{
    public function getEventType(): string
    {
        return 'created';
    }
}
