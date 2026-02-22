<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;
use Manuxi\SuluAppointmentBundle\Service\SubAppointmentStatusSelect;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class SubAppointmentStatusSelectTest extends TestCase
{
    private EntityManagerInterface&MockObject $em;
    private TranslatorInterface&MockObject $translator;
    private SubAppointmentStatusSelect $service;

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

        $this->service = new SubAppointmentStatusSelect($this->em, $this->translator);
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
        $this->assertSame(['scheduled', 'waiting', 'in_treatment', 'paused', 'completed', 'cancelled'], $names);
    }

    public function testGetValuesFormat(): void
    {
        $values = $this->service->getValues('de');

        $first = $values[0];
        $this->assertArrayHasKey('name', $first);
        $this->assertArrayHasKey('value', $first);
        $this->assertArrayHasKey('title', $first);
        $this->assertSame('scheduled', $first['name']);
        $this->assertSame('scheduled:#2196f3', $first['value']);
        $this->assertSame('sulu_appointment.sub_status.scheduled', $first['title']);
    }

    public function testGetColorKnownStatus(): void
    {
        $this->assertSame('#2196f3', $this->service->getColor('scheduled'));
        $this->assertSame('#90caf9', $this->service->getColor('waiting'));
        $this->assertSame('#ff9800', $this->service->getColor('in_treatment'));
        $this->assertSame('#9c27b0', $this->service->getColor('paused'));
        $this->assertSame('#4caf50', $this->service->getColor('completed'));
        $this->assertSame('#f44336', $this->service->getColor('cancelled'));
    }

    public function testGetColorUnknownStatusReturnsFallback(): void
    {
        $this->assertSame('#cccccc', $this->service->getColor('unknown'));
    }

    public function testGetColorUsesCustomSettings(): void
    {
        $settings = new AppointmentSettings();
        $settings->setSubStatusScheduledColor('#111111');

        $repo = $this->createMock(EntityRepository::class);
        $repo->method('findOneBy')->willReturn($settings);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repo);

        $service = new SubAppointmentStatusSelect($em, $this->translator);

        $this->assertSame('#111111', $service->getColor('scheduled'));
    }

    public function testFromFormValueWithColorFormat(): void
    {
        $this->assertSame('scheduled', SubAppointmentStatusSelect::fromFormValue('scheduled:#2196f3'));
        $this->assertSame('completed', SubAppointmentStatusSelect::fromFormValue('completed:#4caf50'));
    }

    public function testFromFormValueRawKey(): void
    {
        $this->assertSame('scheduled', SubAppointmentStatusSelect::fromFormValue('scheduled'));
    }

    public function testFromFormValueNull(): void
    {
        $this->assertNull(SubAppointmentStatusSelect::fromFormValue(null));
    }

    public function testFromFormValueEmpty(): void
    {
        $this->assertNull(SubAppointmentStatusSelect::fromFormValue(''));
    }
}
