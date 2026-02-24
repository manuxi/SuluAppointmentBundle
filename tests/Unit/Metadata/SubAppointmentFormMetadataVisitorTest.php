<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Metadata;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Metadata\SubAppointmentFormMetadataVisitor;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;

class SubAppointmentFormMetadataVisitorTest extends TestCase
{
    private EntityManagerInterface&MockObject $em;
    private EntityRepository&MockObject $repo;
    private SubAppointmentFormMetadataVisitor $visitor;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->repo = $this->createMock(EntityRepository::class);
        $this->em->method('getRepository')->willReturn($this->repo);
        $this->visitor = new SubAppointmentFormMetadataVisitor($this->em);
    }

    public function testSkipsWrongFormKey(): void
    {
        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('other_form');
        $formMetadata->expects($this->never())->method('getItems');

        $this->visitor->visitFormMetadata($formMetadata, 'de');
    }

    public function testSkipsWhenNoResourceField(): void
    {
        $field = new FieldMetadata('title');

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('sub_appointment_details');
        $formMetadata->method('getItems')->willReturn([$field]);

        $this->repo->expects($this->never())->method('findOneBy');

        $this->visitor->visitFormMetadata($formMetadata, 'de');
    }

    public function testSkipsWhenNoDefaultResource(): void
    {
        $resourceField = new FieldMetadata('resource');

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('sub_appointment_details');
        $formMetadata->method('getItems')->willReturn([$resourceField]);

        $this->repo->method('findOneBy')
            ->with(['isDefault' => true, 'active' => true])
            ->willReturn(null);

        $this->visitor->visitFormMetadata($formMetadata, 'de');

        $this->assertEmpty($resourceField->getOptions());
    }

    public function testInjectsDefaultResourceValue(): void
    {
        $resourceField = new FieldMetadata('resource');

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('sub_appointment_details');
        $formMetadata->method('getItems')->willReturn([$resourceField]);

        $resource = $this->createMock(Resource::class);
        $resource->method('getId')->willReturn('42');

        $this->repo->method('findOneBy')
            ->with(['isDefault' => true, 'active' => true])
            ->willReturn($resource);

        $this->visitor->visitFormMetadata($formMetadata, 'de');

        $options = $resourceField->getOptions();
        $this->assertCount(1, $options);
        $this->assertSame('default_value', $options['default_value']->getName());
        $this->assertSame('42', $options['default_value']->getValue());
    }

    public function testFindsFieldInNestedSection(): void
    {
        $resourceField = new FieldMetadata('resource');

        $section = new SectionMetadata('general');
        $section->addItem($resourceField);

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('sub_appointment_details');
        $formMetadata->method('getItems')->willReturn([$section]);

        $resource = $this->createMock(Resource::class);
        $resource->method('getId')->willReturn('7');

        $this->repo->method('findOneBy')->willReturn($resource);

        $this->visitor->visitFormMetadata($formMetadata, 'de');

        $options = $resourceField->getOptions();
        $this->assertCount(1, $options);
        $this->assertSame('7', $options['default_value']->getValue());
    }

    public function testFindsFieldInDeeplyNestedSections(): void
    {
        $resourceField = new FieldMetadata('resource');

        $innerSection = new SectionMetadata('inner');
        $innerSection->addItem($resourceField);

        $outerSection = new SectionMetadata('outer');
        $outerSection->addItem($innerSection);

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('sub_appointment_details');
        $formMetadata->method('getItems')->willReturn([$outerSection]);

        $resource = $this->createMock(Resource::class);
        $resource->method('getId')->willReturn('99');

        $this->repo->method('findOneBy')->willReturn($resource);

        $this->visitor->visitFormMetadata($formMetadata, 'de');

        $options = $resourceField->getOptions();
        $this->assertCount(1, $options);
        $this->assertSame('99', $options['default_value']->getValue());
    }
}
