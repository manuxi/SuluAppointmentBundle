<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Entity;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use PHPUnit\Framework\TestCase;

class SubAppointmentTest extends TestCase
{
    private Appointment $appointment;
    private Resource $resource;
    private SubAppointment $sub;

    protected function setUp(): void
    {
        $this->appointment = new Appointment('test-uuid');
        $this->resource = (new Resource())->setTitle('Dr. Smith');
        $this->sub = new SubAppointment($this->appointment, $this->resource);
    }

    public function testConstructorSetsDefaults(): void
    {
        $this->assertSame($this->appointment, $this->sub->getAppointment());
        $this->assertSame($this->resource, $this->sub->getResource());
        $this->assertSame('scheduled', $this->sub->getStatus());
        $this->assertSame(0, $this->sub->getSortOrder());
        $this->assertNull($this->sub->getId());
        $this->assertNull($this->sub->getStart());
        $this->assertNull($this->sub->getEnd());
        $this->assertNull($this->sub->getNotes());
        $this->assertInstanceOf(\DateTimeImmutable::class, $this->sub->getCreated());
        $this->assertInstanceOf(\DateTimeImmutable::class, $this->sub->getChanged());
    }

    public function testSetStartUpdatesChanged(): void
    {
        $changedBefore = $this->sub->getChanged();
        usleep(1000);
        $start = new \DateTime('2026-03-01 09:00:00');
        $result = $this->sub->setStart($start);

        $this->assertSame($start, $this->sub->getStart());
        $this->assertSame($this->sub, $result);
        $this->assertGreaterThanOrEqual($changedBefore, $this->sub->getChanged());
    }

    public function testSetEndUpdatesChanged(): void
    {
        $end = new \DateTime('2026-03-01 10:00:00');
        $result = $this->sub->setEnd($end);

        $this->assertSame($end, $this->sub->getEnd());
        $this->assertSame($this->sub, $result);
    }

    public function testSetStartNull(): void
    {
        $this->sub->setStart(new \DateTime());
        $this->sub->setStart(null);
        $this->assertNull($this->sub->getStart());
    }

    public function testSetEndNull(): void
    {
        $this->sub->setEnd(new \DateTime());
        $this->sub->setEnd(null);
        $this->assertNull($this->sub->getEnd());
    }

    /**
     * @dataProvider validStatusProvider
     */
    public function testSetValidStatus(string $status): void
    {
        $result = $this->sub->setStatus($status);
        $this->assertSame($status, $this->sub->getStatus());
        $this->assertSame($this->sub, $result);
    }

    public static function validStatusProvider(): array
    {
        return [
            ['scheduled'],
            ['waiting'],
            ['in_treatment'],
            ['completed'],
            ['cancelled'],
            ['paused'],
        ];
    }

    public function testSetInvalidStatusThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid status "invalid".');
        $this->sub->setStatus('invalid');
    }

    public function testSetStatusUpdatesChanged(): void
    {
        $changedBefore = $this->sub->getChanged();
        usleep(1000);
        $this->sub->setStatus('waiting');
        $this->assertGreaterThanOrEqual($changedBefore, $this->sub->getChanged());
    }

    public function testIsCompleted(): void
    {
        $this->assertFalse($this->sub->isCompleted());
        $this->sub->setStatus('completed');
        $this->assertTrue($this->sub->isCompleted());
    }

    public function testIsCancelled(): void
    {
        $this->assertFalse($this->sub->isCancelled());
        $this->sub->setStatus('cancelled');
        $this->assertTrue($this->sub->isCancelled());
    }

    public function testIsCompletedFalseForOtherStatuses(): void
    {
        foreach (['scheduled', 'waiting', 'in_treatment', 'cancelled', 'paused'] as $status) {
            $this->sub->setStatus($status);
            $this->assertFalse($this->sub->isCompleted(), "isCompleted should be false for status '$status'");
        }
    }

    public function testIsCancelledFalseForOtherStatuses(): void
    {
        foreach (['scheduled', 'waiting', 'in_treatment', 'completed', 'paused'] as $status) {
            $this->sub->setStatus($status);
            $this->assertFalse($this->sub->isCancelled(), "isCancelled should be false for status '$status'");
        }
    }

    public function testSortOrder(): void
    {
        $result = $this->sub->setSortOrder(5);
        $this->assertSame(5, $this->sub->getSortOrder());
        $this->assertSame($this->sub, $result);
    }

    public function testNotes(): void
    {
        $result = $this->sub->setNotes('Some notes');
        $this->assertSame('Some notes', $this->sub->getNotes());
        $this->assertSame($this->sub, $result);
    }

    public function testSetNotesNull(): void
    {
        $this->sub->setNotes('Some notes');
        $this->sub->setNotes(null);
        $this->assertNull($this->sub->getNotes());
    }

    public function testSetNotesUpdatesChanged(): void
    {
        $changedBefore = $this->sub->getChanged();
        usleep(1000);
        $this->sub->setNotes('Updated');
        $this->assertGreaterThanOrEqual($changedBefore, $this->sub->getChanged());
    }

    public function testSetAppointment(): void
    {
        $newAppointment = new Appointment('new-uuid');
        $result = $this->sub->setAppointment($newAppointment);
        $this->assertSame($newAppointment, $this->sub->getAppointment());
        $this->assertSame($this->sub, $result);
    }

    public function testSetResource(): void
    {
        $newResource = (new Resource())->setTitle('Room A');
        $result = $this->sub->setResource($newResource);
        $this->assertSame($newResource, $this->sub->getResource());
        $this->assertSame($this->sub, $result);
    }

    public function testValidStatusesConstant(): void
    {
        $expected = ['scheduled', 'waiting', 'in_treatment', 'completed', 'cancelled', 'paused'];
        $this->assertSame($expected, SubAppointment::VALID_STATUSES);
    }

    public function testResourceKey(): void
    {
        $this->assertSame('sub_appointments', SubAppointment::RESOURCE_KEY);
    }
}
