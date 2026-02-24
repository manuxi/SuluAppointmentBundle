<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Domain\Event;

use Manuxi\SuluAppointmentBundle\Domain\Event\AbstractResourceEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\ResourceCreatedEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\ResourceModifiedEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\ResourceRemovedEvent;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Entity\ResourceDimensionContent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Domain\Event\AbstractResourceEvent
 * @covers \Manuxi\SuluAppointmentBundle\Domain\Event\ResourceCreatedEvent
 * @covers \Manuxi\SuluAppointmentBundle\Domain\Event\ResourceModifiedEvent
 * @covers \Manuxi\SuluAppointmentBundle\Domain\Event\ResourceRemovedEvent
 */
class ResourceEventsTest extends TestCase
{
    private Resource $resource;

    protected function setUp(): void
    {
        $this->resource = new Resource();
    }

    public function testGetResourceKey(): void
    {
        $event = new ResourceCreatedEvent($this->resource);
        $this->assertSame('appointment_resources', $event->getResourceKey());
    }

    public function testGetResourceId(): void
    {
        $event = new ResourceCreatedEvent($this->resource);
        $this->assertSame($this->resource->getId(), $event->getResourceId());
    }

    public function testGetResourceTitleWithNoDimensionContent(): void
    {
        $event = new ResourceCreatedEvent($this->resource);
        $this->assertNull($event->getResourceTitle());
    }

    public function testGetResourceTitleWithDimensionContent(): void
    {
        $content = new ResourceDimensionContent($this->resource);
        $content->setTitle('Room A');
        $this->resource->addDimensionContent($content);

        $event = new ResourceCreatedEvent($this->resource);
        $this->assertSame('Room A', $event->getResourceTitle());
    }

    public function testGetResourceSecurityContext(): void
    {
        $event = new ResourceCreatedEvent($this->resource);
        $this->assertSame('sulu.appointments.appointments', $event->getResourceSecurityContext());
    }

    public function testGetAppointmentResource(): void
    {
        $event = new ResourceCreatedEvent($this->resource);
        $this->assertSame($this->resource, $event->getAppointmentResource());
    }

    /**
     * @return array<string, array{class-string<AbstractResourceEvent>, string}>
     */
    public static function eventTypeProvider(): array
    {
        return [
            'created' => [ResourceCreatedEvent::class, 'created'],
            'modified' => [ResourceModifiedEvent::class, 'modified'],
            'removed' => [ResourceRemovedEvent::class, 'removed'],
        ];
    }

    #[DataProvider('eventTypeProvider')]
    public function testEventType(string $eventClass, string $expectedType): void
    {
        $event = new $eventClass($this->resource);
        $this->assertSame($expectedType, $event->getEventType());
    }

    #[DataProvider('eventTypeProvider')]
    public function testAllEventsExtendAbstract(string $eventClass, string $expectedType): void
    {
        $event = new $eventClass($this->resource);
        $this->assertInstanceOf(AbstractResourceEvent::class, $event);
    }
}
