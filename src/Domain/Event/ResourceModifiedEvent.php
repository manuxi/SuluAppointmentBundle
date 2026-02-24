<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Domain\Event;

class ResourceModifiedEvent extends AbstractResourceEvent
{
    public function getEventType(): string
    {
        return 'modified';
    }
}
