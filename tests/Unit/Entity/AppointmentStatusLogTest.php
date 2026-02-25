<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Entity;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentStatusLog;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Entity\AppointmentStatusLog
 */
class AppointmentStatusLogTest extends TestCase
{
    private Appointment $appointment;

    protected function setUp(): void
    {
        $this->appointment = new Appointment('test-uuid');
    }

    public function testConstructorSetsAllValues(): void
    {
        $log = new AppointmentStatusLog(
            $this->appointment,
            'scheduled',
            'confirmed',
            null,
            42,
            'Admin User'
        );

        $this->assertSame($this->appointment, $log->getAppointment());
        $this->assertSame('scheduled', $log->getPreviousStatus());
        $this->assertSame('confirmed', $log->getNewStatus());
        $this->assertNull($log->getSubAppointment());
        $this->assertSame(42, $log->getChangedById());
        $this->assertSame('Admin User', $log->getChangedByName());
    }

    public function testChangedAtIsDateTimeImmutable(): void
    {
        $before = new \DateTimeImmutable();
        $log = new AppointmentStatusLog(
            $this->appointment,
            'scheduled',
            'confirmed'
        );
        $after = new \DateTimeImmutable();

        $this->assertInstanceOf(\DateTimeImmutable::class, $log->getChangedAt());
        $this->assertGreaterThanOrEqual($before, $log->getChangedAt());
        $this->assertLessThanOrEqual($after, $log->getChangedAt());
    }

    public function testConstructorWithNullOptionalParams(): void
    {
        $log = new AppointmentStatusLog(
            $this->appointment,
            'confirmed',
            'cancelled'
        );

        $this->assertNull($log->getChangedById());
        $this->assertNull($log->getChangedByName());
    }

    public function testGetIdReturnsNullWithoutPersistence(): void
    {
        $log = new AppointmentStatusLog(
            $this->appointment,
            'scheduled',
            'arrived'
        );

        $this->assertNull($log->getId());
    }

    public function testGetAppointmentReturnsCorrectInstance(): void
    {
        $log = new AppointmentStatusLog(
            $this->appointment,
            'scheduled',
            'confirmed'
        );

        $this->assertSame($this->appointment, $log->getAppointment());
        $this->assertSame('test-uuid', $log->getAppointment()->getId());
    }

    public function testDifferentStatusTransitions(): void
    {
        $transitions = [
            ['scheduled', 'confirmed'],
            ['confirmed', 'arrived'],
            ['arrived', 'completed'],
            ['scheduled', 'cancelled'],
            ['confirmed', 'did_not_show'],
        ];

        foreach ($transitions as [$from, $to]) {
            $log = new AppointmentStatusLog($this->appointment, $from, $to);
            $this->assertSame($from, $log->getPreviousStatus());
            $this->assertSame($to, $log->getNewStatus());
        }
    }
}
