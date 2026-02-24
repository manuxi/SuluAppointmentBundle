<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Domain\Event;

class ResourceRemovedEvent extends AbstractResourceEvent
{
    public function getEventType(): string
    {
        return 'removed';
    }
}
