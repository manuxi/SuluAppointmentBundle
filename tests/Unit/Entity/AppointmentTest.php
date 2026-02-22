<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Entity;

use Doctrine\Common\Collections\Collection;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use PHPUnit\Framework\TestCase;

class AppointmentTest extends TestCase
{
    public function testConstructorWithUuid(): void
    {
        $appointment = new Appointment('my-test-uuid');
        $this->assertSame('my-test-uuid', $appointment->getId());
    }

    public function testConstructorGeneratesUuid(): void
    {
        $appointment = new Appointment();
        $this->assertNotEmpty($appointment->getId());
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $appointment->getId());
    }

    public function testSetUuid(): void
    {
        $appointment = new Appointment();
        $result = $appointment->setUuid('new-uuid');
        $this->assertSame('new-uuid', $appointment->getId());
        $this->assertSame($appointment, $result);
    }

    public function testSubAppointmentsCollectionEmpty(): void
    {
        $appointment = new Appointment('test');
        $this->assertInstanceOf(Collection::class, $appointment->getSubAppointments());
        $this->assertCount(0, $appointment->getSubAppointments());
    }

    public function testAddSubAppointment(): void
    {
        $appointment = new Appointment('test');
        $resource = (new Resource())->setTitle('Dr. Smith');
        $sub = new SubAppointment($appointment, $resource);

        $result = $appointment->addSubAppointment($sub);

        $this->assertSame($appointment, $result);
        $this->assertCount(1, $appointment->getSubAppointments());
        $this->assertTrue($appointment->getSubAppointments()->contains($sub));
        $this->assertSame($appointment, $sub->getAppointment());
    }

    public function testAddSubAppointmentPreventsDuplicate(): void
    {
        $appointment = new Appointment('test');
        $resource = (new Resource())->setTitle('Dr. Smith');
        $sub = new SubAppointment($appointment, $resource);

        $appointment->addSubAppointment($sub);
        $appointment->addSubAppointment($sub);

        $this->assertCount(1, $appointment->getSubAppointments());
    }

    public function testRemoveSubAppointment(): void
    {
        $appointment = new Appointment('test');
        $resource = (new Resource())->setTitle('Dr. Smith');
        $sub = new SubAppointment($appointment, $resource);

        $appointment->addSubAppointment($sub);
        $result = $appointment->removeSubAppointment($sub);

        $this->assertSame($appointment, $result);
        $this->assertCount(0, $appointment->getSubAppointments());
    }

    public function testSubAppointmentCount(): void
    {
        $appointment = new Appointment('test');
        $resource = (new Resource())->setTitle('Dr. Smith');

        $this->assertSame(0, $appointment->getSubAppointmentCount());

        $appointment->addSubAppointment(new SubAppointment($appointment, $resource));
        $appointment->addSubAppointment(new SubAppointment($appointment, $resource));

        $this->assertSame(2, $appointment->getSubAppointmentCount());
    }

    public function testSubAppointmentCompletedCount(): void
    {
        $appointment = new Appointment('test');
        $resource = (new Resource())->setTitle('Dr. Smith');

        $sub1 = new SubAppointment($appointment, $resource);
        $sub1->setStatus('completed');
        $sub2 = new SubAppointment($appointment, $resource);
        $sub3 = new SubAppointment($appointment, $resource);
        $sub3->setStatus('completed');

        $appointment->addSubAppointment($sub1);
        $appointment->addSubAppointment($sub2);
        $appointment->addSubAppointment($sub3);

        $this->assertSame(2, $appointment->getSubAppointmentCompletedCount());
    }

    public function testProgressZeroWithNoSubs(): void
    {
        $appointment = new Appointment('test');
        $this->assertSame(0, $appointment->getSubAppointmentProgress());
    }

    public function testProgressFullCompletion(): void
    {
        $appointment = new Appointment('test');
        $resource = (new Resource())->setTitle('Dr. Smith');

        $sub1 = new SubAppointment($appointment, $resource);
        $sub1->setStatus('completed');
        $sub2 = new SubAppointment($appointment, $resource);
        $sub2->setStatus('completed');

        $appointment->addSubAppointment($sub1);
        $appointment->addSubAppointment($sub2);

        $this->assertSame(100, $appointment->getSubAppointmentProgress());
    }

    public function testProgressPartial(): void
    {
        $appointment = new Appointment('test');
        $resource = (new Resource())->setTitle('Dr. Smith');

        $sub1 = new SubAppointment($appointment, $resource);
        $sub1->setStatus('completed');
        $sub2 = new SubAppointment($appointment, $resource);
        $sub3 = new SubAppointment($appointment, $resource);

        $appointment->addSubAppointment($sub1);
        $appointment->addSubAppointment($sub2);
        $appointment->addSubAppointment($sub3);

        $this->assertSame(33, $appointment->getSubAppointmentProgress());
    }

    public function testShiftSubAppointmentsPositive(): void
    {
        $appointment = new Appointment('test');
        $resource = (new Resource())->setTitle('Dr. Smith');
        $sub = new SubAppointment($appointment, $resource);
        $sub->setStart(new \DateTime('2026-03-01 09:00:00'));
        $sub->setEnd(new \DateTime('2026-03-01 09:30:00'));
        $appointment->addSubAppointment($sub);

        $appointment->shiftSubAppointments(new \DateInterval('PT1H'), true);

        $this->assertSame('2026-03-01 10:00:00', $sub->getStart()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-03-01 10:30:00', $sub->getEnd()->format('Y-m-d H:i:s'));
    }

    public function testShiftSubAppointmentsNegative(): void
    {
        $appointment = new Appointment('test');
        $resource = (new Resource())->setTitle('Dr. Smith');
        $sub = new SubAppointment($appointment, $resource);
        $sub->setStart(new \DateTime('2026-03-01 10:00:00'));
        $sub->setEnd(new \DateTime('2026-03-01 10:30:00'));
        $appointment->addSubAppointment($sub);

        $appointment->shiftSubAppointments(new \DateInterval('PT1H'), false);

        $this->assertSame('2026-03-01 09:00:00', $sub->getStart()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-03-01 09:30:00', $sub->getEnd()->format('Y-m-d H:i:s'));
    }

    public function testShiftSubAppointmentsSkipsNullDates(): void
    {
        $appointment = new Appointment('test');
        $resource = (new Resource())->setTitle('Dr. Smith');
        $sub = new SubAppointment($appointment, $resource);
        $appointment->addSubAppointment($sub);

        $appointment->shiftSubAppointments(new \DateInterval('PT1H'));

        $this->assertNull($sub->getStart());
        $this->assertNull($sub->getEnd());
    }

    public function testConstants(): void
    {
        $this->assertSame('appointments', Appointment::RESOURCE_KEY);
        $this->assertSame('appointment', Appointment::TEMPLATE_TYPE);
        $this->assertSame('sulu.appointments.appointments', Appointment::SECURITY_CONTEXT);
    }
}
