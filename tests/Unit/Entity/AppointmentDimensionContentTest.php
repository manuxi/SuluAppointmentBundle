<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Entity;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\ContactBundle\Entity\ContactInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent
 */
class AppointmentDimensionContentTest extends TestCase
{
    private Appointment $appointment;
    private AppointmentDimensionContent $content;

    protected function setUp(): void
    {
        $this->appointment = new Appointment('test-uuid');
        $this->content = new AppointmentDimensionContent($this->appointment);
    }

    public function testConstructorSetsAppointment(): void
    {
        $this->assertSame($this->appointment, $this->content->getResource());
    }

    public function testIdIsNullByDefault(): void
    {
        $this->assertNull($this->content->getId());
    }

    public function testDefaultValues(): void
    {
        $this->assertNull($this->content->getTitle());
        $this->assertNull($this->content->getDescription());
        $this->assertNull($this->content->getNotes());
        $this->assertNull($this->content->getStart());
        $this->assertNull($this->content->getEnd());
        $this->assertNull($this->content->getArrivedAt());
        $this->assertSame('scheduled', $this->content->getStatus());
        $this->assertNull($this->content->getAppointmentResource());
        $this->assertNull($this->content->getCustomerName());
        $this->assertNull($this->content->getCustomerEmail());
        $this->assertNull($this->content->getCustomerPhone());
        $this->assertNull($this->content->getSuluContact());
    }

    public function testGetSetTitle(): void
    {
        $result = $this->content->setTitle('Checkup');
        $this->assertSame($this->content, $result);
        $this->assertSame('Checkup', $this->content->getTitle());
    }

    public function testSetTitleNull(): void
    {
        $this->content->setTitle('X');
        $this->content->setTitle(null);
        $this->assertNull($this->content->getTitle());
    }

    public function testGetSetDescription(): void
    {
        $result = $this->content->setDescription('Annual checkup');
        $this->assertSame($this->content, $result);
        $this->assertSame('Annual checkup', $this->content->getDescription());
    }

    public function testGetSetNotes(): void
    {
        $result = $this->content->setNotes('Patient prefers mornings');
        $this->assertSame($this->content, $result);
        $this->assertSame('Patient prefers mornings', $this->content->getNotes());
    }

    public function testGetSetStart(): void
    {
        $date = new \DateTime('2026-03-01 09:00:00');
        $result = $this->content->setStart($date);
        $this->assertSame($this->content, $result);
        $this->assertSame($date, $this->content->getStart());
    }

    public function testSetStartNull(): void
    {
        $this->content->setStart(new \DateTime());
        $this->content->setStart(null);
        $this->assertNull($this->content->getStart());
    }

    public function testGetSetEnd(): void
    {
        $date = new \DateTime('2026-03-01 10:00:00');
        $result = $this->content->setEnd($date);
        $this->assertSame($this->content, $result);
        $this->assertSame($date, $this->content->getEnd());
    }

    public function testGetSetArrivedAt(): void
    {
        $date = new \DateTime('2026-03-01 08:55:00');
        $result = $this->content->setArrivedAt($date);
        $this->assertSame($this->content, $result);
        $this->assertSame($date, $this->content->getArrivedAt());
    }

    public function testGetSetStatus(): void
    {
        $result = $this->content->setStatus('confirmed');
        $this->assertSame($this->content, $result);
        $this->assertSame('confirmed', $this->content->getStatus());
    }

    public function testSetStatusNull(): void
    {
        $this->content->setStatus(null);
        $this->assertNull($this->content->getStatus());
    }

    public function testGetSetAppointmentResource(): void
    {
        $resource = new Resource();
        $result = $this->content->setAppointmentResource($resource);
        $this->assertSame($this->content, $result);
        $this->assertSame($resource, $this->content->getAppointmentResource());
    }

    public function testSetAppointmentResourceNull(): void
    {
        $resource = new Resource();
        $this->content->setAppointmentResource($resource);
        $this->content->setAppointmentResource(null);
        $this->assertNull($this->content->getAppointmentResource());
    }

    public function testGetResourceIdReturnsNullWhenNoResource(): void
    {
        $this->assertNull($this->content->getResourceId());
    }

    public function testGetResourceIdReturnsIdWhenResourceSet(): void
    {
        $resource = new Resource();
        $this->content->setAppointmentResource($resource);

        $this->assertSame($resource->getId(), $this->content->getResourceId());
        $this->assertNotNull($this->content->getResourceId());
    }

    public function testGetSetCustomerName(): void
    {
        $result = $this->content->setCustomerName('John Doe');
        $this->assertSame($this->content, $result);
        $this->assertSame('John Doe', $this->content->getCustomerName());
    }

    public function testGetSetCustomerEmail(): void
    {
        $result = $this->content->setCustomerEmail('john@example.com');
        $this->assertSame($this->content, $result);
        $this->assertSame('john@example.com', $this->content->getCustomerEmail());
    }

    public function testGetSetCustomerPhone(): void
    {
        $result = $this->content->setCustomerPhone('+49 123 456789');
        $this->assertSame($this->content, $result);
        $this->assertSame('+49 123 456789', $this->content->getCustomerPhone());
    }

    public function testGetSetSuluContact(): void
    {
        /** @var ContactInterface&MockObject $contact */
        $contact = $this->createMock(ContactInterface::class);

        $result = $this->content->setSuluContact($contact);
        $this->assertSame($this->content, $result);
        $this->assertSame($contact, $this->content->getSuluContact());
    }

    public function testSetSuluContactNull(): void
    {
        $contact = $this->createMock(ContactInterface::class);
        $this->content->setSuluContact($contact);
        $this->content->setSuluContact(null);
        $this->assertNull($this->content->getSuluContact());
    }

    public function testCopyAttributesFrom(): void
    {
        $resource = new Resource();
        /** @var ContactInterface&MockObject $contact */
        $contact = $this->createMock(ContactInterface::class);

        $source = new AppointmentDimensionContent($this->appointment);
        $source->setTitle('Source Title');
        $source->setDescription('Source Desc');
        $source->setNotes('Source Notes');
        $source->setStart(new \DateTime('2026-03-01 09:00'));
        $source->setEnd(new \DateTime('2026-03-01 10:00'));
        $source->setArrivedAt(new \DateTime('2026-03-01 08:55'));
        $source->setStatus('confirmed');
        $source->setAppointmentResource($resource);
        $source->setCustomerName('Jane');
        $source->setCustomerEmail('jane@example.com');
        $source->setCustomerPhone('+49 111');
        $source->setSuluContact($contact);

        $this->content->copyAttributesFrom($source);

        $this->assertSame('Source Title', $this->content->getTitle());
        $this->assertSame('Source Desc', $this->content->getDescription());
        $this->assertSame('Source Notes', $this->content->getNotes());
        $this->assertSame($source->getStart(), $this->content->getStart());
        $this->assertSame($source->getEnd(), $this->content->getEnd());
        $this->assertSame($source->getArrivedAt(), $this->content->getArrivedAt());
        $this->assertSame('confirmed', $this->content->getStatus());
        $this->assertSame($resource, $this->content->getAppointmentResource());
        $this->assertSame('Jane', $this->content->getCustomerName());
        $this->assertSame('jane@example.com', $this->content->getCustomerEmail());
        $this->assertSame('+49 111', $this->content->getCustomerPhone());
        $this->assertSame($contact, $this->content->getSuluContact());
    }

    public function testCopyAttributesFromIgnoresNonSelfInstance(): void
    {
        $this->content->setTitle('Original');

        $other = $this->createMock(DimensionContentInterface::class);
        $this->content->copyAttributesFrom($other);

        $this->assertSame('Original', $this->content->getTitle());
    }

    public function testGetResourceKeyReturnsAppointmentConstant(): void
    {
        $this->assertSame(Appointment::RESOURCE_KEY, AppointmentDimensionContent::getResourceKey());
        $this->assertSame('appointments', AppointmentDimensionContent::getResourceKey());
    }
}
