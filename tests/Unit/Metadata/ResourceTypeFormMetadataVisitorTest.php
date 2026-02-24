<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Metadata;

use Manuxi\SuluAppointmentBundle\Metadata\ResourceTypeFormMetadataVisitor;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Metadata\ResourceTypeFormMetadataVisitor
 */
class ResourceTypeFormMetadataVisitorTest extends TestCase
{
    private TranslatorInterface&MockObject $translator;

    protected function setUp(): void
    {
        $this->translator = $this->createMock(TranslatorInterface::class);
    }

    private function createVisitor(array $types = ['doctor', 'room', 'device']): ResourceTypeFormMetadataVisitor
    {
        return new ResourceTypeFormMetadataVisitor($types, $this->translator);
    }

    public function testSkipsNonResourceDetailsForms(): void
    {
        $visitor = $this->createVisitor();

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('appointment_details');
        $formMetadata->expects($this->never())->method('getItems');

        $visitor->visitFormMetadata($formMetadata, 'en');
    }

    public function testSkipsWhenNoTypeFieldFound(): void
    {
        $visitor = $this->createVisitor();

        $field = new FieldMetadata('name');
        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('resource_details');
        $formMetadata->method('getItems')->willReturn([$field]);

        // If no type field is found, translator should never be called
        $this->translator->expects($this->never())->method('trans');

        $visitor->visitFormMetadata($formMetadata, 'en');
    }

    public function testAddsValuesOptionWithTranslatedLabels(): void
    {
        $visitor = $this->createVisitor(['doctor', 'room']);

        $typeField = new FieldMetadata('type');

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('resource_details');
        $formMetadata->method('getItems')->willReturn([$typeField]);

        $this->translator->method('trans')
            ->willReturnCallback(function (string $key, array $params, string $domain, string $locale) {
                return match ($key) {
                    'sulu_appointment.resource_type.doctor' => 'Doctor',
                    'sulu_appointment.resource_type.room' => 'Room',
                    default => $key,
                };
            });

        $visitor->visitFormMetadata($formMetadata, 'en');

        $options = $typeField->getOptions();
        $this->assertArrayHasKey('values', $options);
        $this->assertArrayHasKey('default_value', $options);
    }

    public function testSetsDefaultValueToFirstTypeKey(): void
    {
        $visitor = $this->createVisitor(['room', 'doctor']);

        $typeField = new FieldMetadata('type');

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('resource_details');
        $formMetadata->method('getItems')->willReturn([$typeField]);

        $this->translator->method('trans')->willReturn('Translated');

        $visitor->visitFormMetadata($formMetadata, 'de');

        $options = $typeField->getOptions();
        $this->assertSame('room', $options['default_value']->getValue());
    }

    public function testTranslatorIsCalledWithCorrectParameters(): void
    {
        $visitor = $this->createVisitor(['doctor']);

        $typeField = new FieldMetadata('type');

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('resource_details');
        $formMetadata->method('getItems')->willReturn([$typeField]);

        $this->translator->expects($this->once())
            ->method('trans')
            ->with('sulu_appointment.resource_type.doctor', [], 'admin', 'de')
            ->willReturn('Arzt');

        $visitor->visitFormMetadata($formMetadata, 'de');
    }

    public function testFindsFieldInNestedSections(): void
    {
        $visitor = $this->createVisitor(['doctor']);

        $typeField = new FieldMetadata('type');

        $section = new SectionMetadata('general');
        $section->addItem($typeField);

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('resource_details');
        $formMetadata->method('getItems')->willReturn([$section]);

        $this->translator->method('trans')->willReturn('Doctor');

        $visitor->visitFormMetadata($formMetadata, 'en');

        $options = $typeField->getOptions();
        $this->assertArrayHasKey('values', $options);
        $this->assertArrayHasKey('default_value', $options);
    }

    public function testFindsFieldInDeeplyNestedSections(): void
    {
        $visitor = $this->createVisitor(['device']);

        $typeField = new FieldMetadata('type');

        $innerSection = new SectionMetadata('inner');
        $innerSection->addItem($typeField);

        $outerSection = new SectionMetadata('outer');
        $outerSection->addItem($innerSection);

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('resource_details');
        $formMetadata->method('getItems')->willReturn([$outerSection]);

        $this->translator->method('trans')->willReturn('Device');

        $visitor->visitFormMetadata($formMetadata, 'en');

        $options = $typeField->getOptions();
        $this->assertArrayHasKey('values', $options);
        $this->assertSame('device', $options['default_value']->getValue());
    }

    public function testWorksWithEmptyResourceTypes(): void
    {
        $visitor = $this->createVisitor([]);

        $typeField = new FieldMetadata('type');

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('resource_details');
        $formMetadata->method('getItems')->willReturn([$typeField]);

        $this->translator->expects($this->never())->method('trans');

        $visitor->visitFormMetadata($formMetadata, 'en');

        $options = $typeField->getOptions();
        // values option is always added, but no default_value when empty
        $this->assertArrayHasKey('values', $options);
        $this->assertArrayNotHasKey('default_value', $options);
    }

    public function testDoesNotMatchFieldWithDifferentName(): void
    {
        $visitor = $this->createVisitor(['doctor']);

        $otherField = new FieldMetadata('resource_type');

        $formMetadata = $this->createMock(FormMetadata::class);
        $formMetadata->method('getKey')->willReturn('resource_details');
        $formMetadata->method('getItems')->willReturn([$otherField]);

        $this->translator->expects($this->never())->method('trans');

        $visitor->visitFormMetadata($formMetadata, 'en');
    }
}
