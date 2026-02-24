<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Entity;

use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Entity\ResourceDimensionContent;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\MediaBundle\Entity\MediaInterface;
use Sulu\Content\Domain\Model\ContentRichEntityInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Entity\ResourceDimensionContent
 */
class ResourceDimensionContentTest extends TestCase
{
    private Resource $resource;
    private ResourceDimensionContent $content;

    protected function setUp(): void
    {
        $this->resource = new Resource();
        $this->content = new ResourceDimensionContent($this->resource);
    }

    public function testConstructorSetsResource(): void
    {
        $this->assertSame($this->resource, $this->content->getAppointmentResource());
    }

    public function testGetResourceReturnsContentRichEntity(): void
    {
        $result = $this->content->getResource();
        $this->assertInstanceOf(ContentRichEntityInterface::class, $result);
        $this->assertSame($this->resource, $result);
    }

    public function testIdIsNullByDefault(): void
    {
        $this->assertNull($this->content->getId());
    }

    public function testDefaultValues(): void
    {
        $this->assertNull($this->content->getTitle());
        $this->assertNull($this->content->getDescription());
        $this->assertNull($this->content->getImage());
    }

    public function testGetSetTitle(): void
    {
        $result = $this->content->setTitle('Meeting Room');
        $this->assertSame($this->content, $result);
        $this->assertSame('Meeting Room', $this->content->getTitle());
    }

    public function testSetTitleNull(): void
    {
        $this->content->setTitle('Something');
        $this->content->setTitle(null);
        $this->assertNull($this->content->getTitle());
    }

    public function testGetSetDescription(): void
    {
        $result = $this->content->setDescription('A large room with projector');
        $this->assertSame($this->content, $result);
        $this->assertSame('A large room with projector', $this->content->getDescription());
    }

    public function testSetDescriptionNull(): void
    {
        $this->content->setDescription('desc');
        $this->content->setDescription(null);
        $this->assertNull($this->content->getDescription());
    }

    public function testGetSetImage(): void
    {
        /** @var MediaInterface&MockObject $media */
        $media = $this->createMock(MediaInterface::class);

        $result = $this->content->setImage($media);
        $this->assertSame($this->content, $result);
        $this->assertSame($media, $this->content->getImage());
    }

    public function testSetImageNull(): void
    {
        $media = $this->createMock(MediaInterface::class);
        $this->content->setImage($media);
        $this->content->setImage(null);
        $this->assertNull($this->content->getImage());
    }

    public function testGetImageDataReturnsNullWhenNoImage(): void
    {
        $this->assertNull($this->content->getImageData());
    }

    public function testGetImageDataReturnsArrayWithId(): void
    {
        /** @var MediaInterface&MockObject $media */
        $media = $this->createMock(MediaInterface::class);
        $media->method('getId')->willReturn(42);

        $this->content->setImage($media);

        $this->assertSame(['id' => 42], $this->content->getImageData());
    }

    public function testCopyAttributesFrom(): void
    {
        /** @var MediaInterface&MockObject $media */
        $media = $this->createMock(MediaInterface::class);

        $source = new ResourceDimensionContent($this->resource);
        $source->setTitle('Source Title');
        $source->setDescription('Source Desc');
        $source->setImage($media);

        $this->content->copyAttributesFrom($source);

        $this->assertSame('Source Title', $this->content->getTitle());
        $this->assertSame('Source Desc', $this->content->getDescription());
        $this->assertSame($media, $this->content->getImage());
    }

    public function testCopyAttributesFromIgnoresNonSelfInstance(): void
    {
        $this->content->setTitle('Original');

        $other = $this->createMock(DimensionContentInterface::class);
        $this->content->copyAttributesFrom($other);

        $this->assertSame('Original', $this->content->getTitle());
    }

    public function testGetResourceKeyReturnsResourceConstant(): void
    {
        $this->assertSame(Resource::RESOURCE_KEY, ResourceDimensionContent::getResourceKey());
        $this->assertSame('appointment_resources', ResourceDimensionContent::getResourceKey());
    }
}
