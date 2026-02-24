<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Entity;

use Doctrine\Common\Collections\Collection;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Entity\ResourceDimensionContent;
use PHPUnit\Framework\TestCase;
use Sulu\Content\Domain\Model\ContentRichEntityInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Entity\Resource
 */
class ResourceTest extends TestCase
{
    private Resource $resource;

    protected function setUp(): void
    {
        $this->resource = new Resource();
    }

    public function testConstructorGeneratesUuid(): void
    {
        $this->assertNotNull($this->resource->getId());
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $this->resource->getId());
    }

    public function testConstructorInitializesDimensionContents(): void
    {
        $this->assertInstanceOf(Collection::class, $this->resource->getDimensionContents());
        $this->assertCount(0, $this->resource->getDimensionContents());
    }

    public function testConstants(): void
    {
        $this->assertSame('appointment_resources', Resource::RESOURCE_KEY);
        $this->assertSame('resources', Resource::LIST_KEY);
        $this->assertSame('resource_details', Resource::FORM_KEY);
        $this->assertSame('sulu.appointments.resources', Resource::SECURITY_CONTEXT);
        $this->assertSame('resource', Resource::TEMPLATE_TYPE);
    }

    public function testDefaultValues(): void
    {
        $this->assertSame('doctor', $this->resource->getType());
        $this->assertSame('#3788d8', $this->resource->getColor());
        $this->assertNull($this->resource->getIcon());
        $this->assertTrue($this->resource->isActive());
        $this->assertFalse($this->resource->isDefault());
        $this->assertNull($this->resource->getCapacity());
        $this->assertNull($this->resource->getBuilding());
        $this->assertSame([], $this->resource->getFeatures());
    }

    public function testGetSetType(): void
    {
        $result = $this->resource->setType('room');
        $this->assertSame($this->resource, $result);
        $this->assertSame('room', $this->resource->getType());
    }

    public function testGetSetColor(): void
    {
        $result = $this->resource->setColor('#ff0000');
        $this->assertSame($this->resource, $result);
        $this->assertSame('#ff0000', $this->resource->getColor());
    }

    public function testGetSetIcon(): void
    {
        $result = $this->resource->setIcon('su-calendar');
        $this->assertSame($this->resource, $result);
        $this->assertSame('su-calendar', $this->resource->getIcon());
    }

    public function testSetIconNull(): void
    {
        $this->resource->setIcon('su-calendar');
        $this->resource->setIcon(null);
        $this->assertNull($this->resource->getIcon());
    }

    public function testIsSetActive(): void
    {
        $result = $this->resource->setActive(false);
        $this->assertSame($this->resource, $result);
        $this->assertFalse($this->resource->isActive());
    }

    public function testIsSetDefault(): void
    {
        $result = $this->resource->setIsDefault(true);
        $this->assertSame($this->resource, $result);
        $this->assertTrue($this->resource->isDefault());
    }

    public function testGetSetCapacity(): void
    {
        $result = $this->resource->setCapacity(10);
        $this->assertSame($this->resource, $result);
        $this->assertSame(10, $this->resource->getCapacity());
    }

    public function testSetCapacityNull(): void
    {
        $this->resource->setCapacity(10);
        $this->resource->setCapacity(null);
        $this->assertNull($this->resource->getCapacity());
    }

    public function testGetSetBuilding(): void
    {
        $result = $this->resource->setBuilding('Building A');
        $this->assertSame($this->resource, $result);
        $this->assertSame('Building A', $this->resource->getBuilding());
    }

    public function testSetBuildingNull(): void
    {
        $this->resource->setBuilding('X');
        $this->resource->setBuilding(null);
        $this->assertNull($this->resource->getBuilding());
    }

    public function testGetSetFeatures(): void
    {
        $features = ['wifi', 'projector', 'whiteboard'];
        $result = $this->resource->setFeatures($features);
        $this->assertSame($this->resource, $result);
        $this->assertSame($features, $this->resource->getFeatures());
    }

    public function testSetFeaturesNull(): void
    {
        $this->resource->setFeatures(null);
        $this->assertNull($this->resource->getFeatures());
    }

    public function testAddDimensionContent(): void
    {
        $content = $this->createMock(DimensionContentInterface::class);
        $this->resource->addDimensionContent($content);

        $this->assertCount(1, $this->resource->getDimensionContents());
        $this->assertTrue($this->resource->getDimensionContents()->contains($content));
    }

    public function testRemoveDimensionContent(): void
    {
        $content = $this->createMock(DimensionContentInterface::class);
        $this->resource->addDimensionContent($content);
        $this->resource->removeDimensionContent($content);

        $this->assertCount(0, $this->resource->getDimensionContents());
    }

    public function testCreateDimensionContent(): void
    {
        $content = $this->resource->createDimensionContent();

        $this->assertInstanceOf(ResourceDimensionContent::class, $content);
        $this->assertInstanceOf(DimensionContentInterface::class, $content);
        $this->assertSame($this->resource, $content->getAppointmentResource());
    }

    public function testCloneDimensionContentsTo(): void
    {
        $content = new ResourceDimensionContent($this->resource);
        $content->setTitle('Test Title');
        $this->resource->addDimensionContent($content);

        $target = new Resource();
        $this->resource->cloneDimensionContentsTo($target);

        $this->assertCount(1, $target->getDimensionContents());
    }

    public function testCloneDimensionContentsToIgnoresNonSelf(): void
    {
        $content = new ResourceDimensionContent($this->resource);
        $this->resource->addDimensionContent($content);

        $target = $this->createMock(ContentRichEntityInterface::class);
        $target->expects($this->never())->method($this->anything());

        $this->resource->cloneDimensionContentsTo($target);
    }

    public function testUniqueIds(): void
    {
        $resource1 = new Resource();
        $resource2 = new Resource();

        $this->assertNotSame($resource1->getId(), $resource2->getId());
    }
}
