<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Domain\Event;

use Manuxi\SuluAppointmentBundle\Domain\Event\AbstractAppointmentEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentCreatedEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentModifiedEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentRemovedEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentRestoredEvent;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Domain\Event\AbstractAppointmentEvent
 * @covers \Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentCreatedEvent
 * @covers \Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentModifiedEvent
 * @covers \Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentRemovedEvent
 * @covers \Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentRestoredEvent
 */
class AppointmentEventsTest extends TestCase
{
    private Appointment $appointment;

    protected function setUp(): void
    {
        $this->appointment = new Appointment('event-test-uuid');
    }

    public function testGetResourceKey(): void
    {
        $event = new AppointmentCreatedEvent($this->appointment);
        $this->assertSame('appointments', $event->getResourceKey());
    }

    public function testGetResourceId(): void
    {
        $event = new AppointmentCreatedEvent($this->appointment);
        $this->assertSame('event-test-uuid', $event->getResourceId());
    }

    public function testGetResourceTitleWithNoDimensionContent(): void
    {
        $event = new AppointmentCreatedEvent($this->appointment);
        $this->assertNull($event->getResourceTitle());
    }

    public function testGetResourceTitleWithDimensionContent(): void
    {
        $content = new AppointmentDimensionContent($this->appointment);
        $content->setTitle('Doctor Visit');
        $this->appointment->addDimensionContent($content);

        $event = new AppointmentCreatedEvent($this->appointment);
        $this->assertSame('Doctor Visit', $event->getResourceTitle());
    }

    public function testGetResourceSecurityContext(): void
    {
        $event = new AppointmentCreatedEvent($this->appointment);
        $this->assertSame('sulu.appointments.appointments', $event->getResourceSecurityContext());
    }

    public function testGetAppointment(): void
    {
        $event = new AppointmentCreatedEvent($this->appointment);
        $this->assertSame($this->appointment, $event->getAppointment());
    }

    /**
     * @return array<string, array{class-string<AbstractAppointmentEvent>, string}>
     */
    public static function eventTypeProvider(): array
    {
        return [
            'created' => [AppointmentCreatedEvent::class, 'created'],
            'modified' => [AppointmentModifiedEvent::class, 'modified'],
            'removed' => [AppointmentRemovedEvent::class, 'removed'],
            'restored' => [AppointmentRestoredEvent::class, 'restored'],
        ];
    }

    #[DataProvider('eventTypeProvider')]
    public function testEventType(string $eventClass, string $expectedType): void
    {
        $event = new $eventClass($this->appointment);
        $this->assertSame($expectedType, $event->getEventType());
    }

    #[DataProvider('eventTypeProvider')]
    public function testAllEventsExtendAbstract(string $eventClass, string $expectedType): void
    {
        $event = new $eventClass($this->appointment);
        $this->assertInstanceOf(AbstractAppointmentEvent::class, $event);
    }
}
