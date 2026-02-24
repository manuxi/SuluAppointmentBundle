<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Domain\Event;

use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Sulu\Bundle\ActivityBundle\Domain\Event\DomainEvent;

abstract class AbstractResourceEvent extends DomainEvent
{
    public function __construct(
        private Resource $resource
    ) {
        parent::__construct();
    }

    public function getResourceKey(): string
    {
        return Resource::RESOURCE_KEY;
    }

    public function getResourceId(): string
    {
        return (string) $this->resource->getId();
    }

    public function getResourceTitle(): ?string
    {
        $content = $this->resource->getDimensionContents()->first();
        return $content ? $content->getTitle() : null;
    }

    public function getResourceSecurityContext(): ?string
    {
        return 'sulu.appointments.appointments';
    }

    public function getAppointmentResource(): Resource
    {
        return $this->resource;
    }
}
