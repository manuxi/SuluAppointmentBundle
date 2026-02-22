<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;
use Manuxi\SuluAppointmentBundle\Service\AppointmentStatusSelect;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class AppointmentStatusSelectTest extends TestCase
{
    private EntityManagerInterface&MockObject $em;
    private TranslatorInterface&MockObject $translator;
    private AppointmentStatusSelect $service;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->translator = $this->createMock(TranslatorInterface::class);

        $repo = $this->createMock(EntityRepository::class);
        $repo->method('findOneBy')->willReturn(null);
        $this->em->method('getRepository')->willReturn($repo);

        $this->translator->method('trans')->willReturnCallback(
            fn(string $id) => $id
        );

        $this->service = new AppointmentStatusSelect($this->em, $this->translator);
    }

    public function testGetDefaultValue(): void
    {
        $this->assertSame('scheduled', $this->service->getDefaultValue());
    }

    public function testGetValuesReturnsAllStatuses(): void
    {
        $values = $this->service->getValues('de');

        $this->assertCount(6, $values);

        $names = array_column($values, 'name');
        $this->assertSame(['scheduled', 'confirmed', 'arrived', 'cancelled', 'completed', 'did_not_show'], $names);
    }

    public function testGetValuesFormat(): void
    {
        $values = $this->service->getValues('de');
        $first = $values[0];

        $this->assertSame('scheduled', $first['name']);
        $this->assertSame('scheduled:#2196f3', $first['value']);
        $this->assertSame('sulu_appointment.status.scheduled', $first['title']);
    }

    public function testGetColorKnownStatuses(): void
    {
        $this->assertSame('#2196f3', $this->service->getColor('scheduled'));
        $this->assertSame('#4caf50', $this->service->getColor('confirmed'));
        $this->assertSame('#ff9800', $this->service->getColor('arrived'));
        $this->assertSame('#f44336', $this->service->getColor('cancelled'));
        $this->assertSame('#9e9e9e', $this->service->getColor('completed'));
        $this->assertSame('#795548', $this->service->getColor('did_not_show'));
    }

    public function testGetColorUnknownReturnsFallback(): void
    {
        $this->assertSame('#cccccc', $this->service->getColor('nonexistent'));
    }

    public function testGetColorUsesCustomSettings(): void
    {
        $settings = new AppointmentSettings();
        $settings->setStatusScheduledColor('#aabbcc');

        $repo = $this->createMock(EntityRepository::class);
        $repo->method('findOneBy')->willReturn($settings);
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repo);

        $service = new AppointmentStatusSelect($em, $this->translator);
        $this->assertSame('#aabbcc', $service->getColor('scheduled'));
    }

    public function testGetStatusName(): void
    {
        $name = $this->service->getStatusName('scheduled', 'de');
        $this->assertSame('sulu_appointment.status.scheduled', $name);
    }

    public function testToFormValue(): void
    {
        $this->assertSame('scheduled:#2196f3', $this->service->toFormValue('scheduled'));
        $this->assertSame('confirmed:#4caf50', $this->service->toFormValue('confirmed'));
    }

    public function testToFormValueNull(): void
    {
        $this->assertNull($this->service->toFormValue(null));
    }

    public function testToFormValueEmpty(): void
    {
        $this->assertNull($this->service->toFormValue(''));
    }

    public function testFromFormValueWithColorFormat(): void
    {
        $this->assertSame('scheduled', AppointmentStatusSelect::fromFormValue('scheduled:#2196f3'));
    }

    public function testFromFormValueRawKey(): void
    {
        $this->assertSame('confirmed', AppointmentStatusSelect::fromFormValue('confirmed'));
    }

    public function testFromFormValueNull(): void
    {
        $this->assertNull(AppointmentStatusSelect::fromFormValue(null));
    }

    public function testFromFormValueEmpty(): void
    {
        $this->assertNull(AppointmentStatusSelect::fromFormValue(''));
    }

    public function testBidirectionalConversion(): void
    {
        $formValue = $this->service->toFormValue('arrived');
        $key = AppointmentStatusSelect::fromFormValue($formValue);
        $this->assertSame('arrived', $key);
    }
}
