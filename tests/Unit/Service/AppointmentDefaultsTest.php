<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use Manuxi\SuluAppointmentBundle\Service\AppointmentDefaults;
use Manuxi\SuluAppointmentBundle\Service\AvailableTimeService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class AppointmentDefaultsTest extends TestCase
{
    private RequestStack $requestStack;
    private EntityManagerInterface&MockObject $em;
    private AppointmentRepository&MockObject $appointmentRepository;
    private AvailableTimeService&MockObject $availableTimeService;
    private AppointmentDefaults $service;

    protected function setUp(): void
    {
        $this->requestStack = new RequestStack();
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->appointmentRepository = $this->createMock(AppointmentRepository::class);
        $this->availableTimeService = $this->createMock(AvailableTimeService::class);

        $repo = $this->createMock(EntityRepository::class);
        $repo->method('findOneBy')->willReturn(null);
        $this->em->method('getRepository')->willReturn($repo);

        $this->service = new AppointmentDefaults(
            $this->requestStack,
            $this->em,
            $this->appointmentRepository,
            $this->availableTimeService
        );
    }

    public function testGetDefaultStartWithSlotFound(): void
    {
        $start = new \DateTime('2026-03-02 09:00:00');
        $end = new \DateTime('2026-03-02 09:15:00');

        $this->availableTimeService->method('findNextFreeSlot')
            ->willReturn(['start' => $start, 'end' => $end]);

        $request = Request::create('/admin/api/appointments/defaults', 'GET', [
            'date' => '2026-03-02',
            'locale' => 'de',
        ]);
        $this->requestStack->push($request);

        $result = $this->service->getDefaultStart();
        $this->assertStringContainsString('2026-03-02', $result);
        $this->assertStringContainsString('09:00', $result);
    }

    public function testGetDefaultEndWithSlotFound(): void
    {
        $start = new \DateTime('2026-03-02 09:00:00');
        $end = new \DateTime('2026-03-02 09:15:00');

        $this->availableTimeService->method('findNextFreeSlot')
            ->willReturn(['start' => $start, 'end' => $end]);

        $request = Request::create('/admin/api/appointments/defaults', 'GET', [
            'date' => '2026-03-02',
            'locale' => 'de',
        ]);
        $this->requestStack->push($request);

        $result = $this->service->getDefaultEnd();
        $this->assertStringContainsString('2026-03-02', $result);
        $this->assertStringContainsString('09:15', $result);
    }

    public function testFallbackWhenNoSlotFound(): void
    {
        $this->availableTimeService->method('findNextFreeSlot')->willReturn(null);

        $request = Request::create('/admin/api/appointments/defaults', 'GET', [
            'date' => '2026-03-02',
            'locale' => 'de',
        ]);
        $this->requestStack->push($request);

        $result = $this->service->getDefaultStart();
        $this->assertStringContainsString('09:00', $result);
    }

    public function testFallbackEndWhenNoSlotFound(): void
    {
        $this->availableTimeService->method('findNextFreeSlot')->willReturn(null);

        $request = Request::create('/admin/api/appointments/defaults', 'GET', [
            'date' => '2026-03-02',
            'locale' => 'de',
        ]);
        $this->requestStack->push($request);

        $result = $this->service->getDefaultEnd();
        $this->assertStringContainsString('09:15', $result);
    }

    public function testNoRequestContext(): void
    {
        $start = new \DateTime('2026-03-02 09:00:00');
        $end = new \DateTime('2026-03-02 09:15:00');

        $this->availableTimeService->method('findNextFreeSlot')
            ->willReturn(['start' => $start, 'end' => $end]);

        // No request pushed
        $result = $this->service->getDefaultStart();
        $this->assertNotEmpty($result);
    }

    public function testInvalidDateFallsBackToNow(): void
    {
        $start = new \DateTime('2026-03-02 09:00:00');
        $end = new \DateTime('2026-03-02 09:15:00');

        $this->availableTimeService->method('findNextFreeSlot')
            ->willReturn(['start' => $start, 'end' => $end]);

        $request = Request::create('/admin/api/appointments/defaults', 'GET', [
            'date' => 'not-a-valid-date',
            'locale' => 'de',
        ]);
        $this->requestStack->push($request);

        // Should not throw, falls back to current date
        $result = $this->service->getDefaultStart();
        $this->assertNotEmpty($result);
    }

    public function testDefaultLocaleFallback(): void
    {
        $start = new \DateTime('2026-03-02 09:00:00');
        $end = new \DateTime('2026-03-02 09:15:00');

        $this->availableTimeService->method('findNextFreeSlot')
            ->willReturn(['start' => $start, 'end' => $end]);

        $request = Request::create('/admin/api/appointments/defaults', 'GET', [
            'date' => '2026-03-02',
        ]);
        $this->requestStack->push($request);

        // Should use 'de' as default locale
        $result = $this->service->getDefaultStart();
        $this->assertNotEmpty($result);
    }
}
