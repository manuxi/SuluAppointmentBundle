<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Service;

use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use Manuxi\SuluAppointmentBundle\Service\AvailableTimeService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AvailableTimeServiceTest extends TestCase
{
    private AppointmentRepository&MockObject $repository;
    private AvailableTimeService $service;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(AppointmentRepository::class);
        $this->repository->method('findForCalendar')->willReturn([]);
        $this->service = new AvailableTimeService($this->repository);
    }

    public function testGetAvailablePeriodsNullSettings(): void
    {
        $date = new \DateTime('2026-03-02'); // Monday

        $periods = $this->service->getAvailablePeriodsForDay($date, null);

        $this->assertCount(2, $periods);
        $this->assertSame('08:00', $periods[0]['start']);
        $this->assertSame('12:00', $periods[0]['end']);
        $this->assertSame('13:00', $periods[1]['start']);
        $this->assertSame('17:00', $periods[1]['end']);
    }

    public function testGetAvailablePeriodsWithBusinessHours(): void
    {
        $settings = new AppointmentSettings();
        $settings->setBusinessHours([
            'monday' => [
                'enabled' => true,
                'slots' => [
                    ['start' => '09:00', 'end' => '12:00'],
                    ['start' => '14:00', 'end' => '18:00'],
                ],
            ],
        ]);

        $date = new \DateTime('2026-03-02'); // Monday
        $periods = $this->service->getAvailablePeriodsForDay($date, $settings);

        $this->assertCount(2, $periods);
        $this->assertSame('09:00', $periods[0]['start']);
        $this->assertSame('18:00', $periods[1]['end']);
    }

    public function testGetAvailablePeriodsDisabledDay(): void
    {
        $settings = new AppointmentSettings();
        $settings->setBusinessHours([
            'monday' => ['enabled' => false],
        ]);

        $date = new \DateTime('2026-03-02'); // Monday
        $periods = $this->service->getAvailablePeriodsForDay($date, $settings);

        $this->assertSame([], $periods);
    }

    public function testGetAvailablePeriodsUnconfiguredDayFallsBack(): void
    {
        $settings = new AppointmentSettings();
        $settings->setBusinessHours([
            'tuesday' => ['enabled' => true, 'slots' => [['start' => '09:00', 'end' => '17:00']]],
        ]);

        $date = new \DateTime('2026-03-02'); // Monday (not configured)
        $periods = $this->service->getAvailablePeriodsForDay($date, $settings);

        $this->assertCount(2, $periods);
        $this->assertSame('08:00', $periods[0]['start']);
    }

    public function testGetAvailablePeriodsCache(): void
    {
        $date = new \DateTime('2026-03-02');
        $first = $this->service->getAvailablePeriodsForDay($date, null);
        $second = $this->service->getAvailablePeriodsForDay($date, null);

        $this->assertSame($first, $second);
    }

    public function testClearCache(): void
    {
        $date = new \DateTime('2026-03-02');
        $this->service->getAvailablePeriodsForDay($date, null);
        $this->service->clearCache();

        // After clearing, it should re-compute (same result but different execution path)
        $result = $this->service->getAvailablePeriodsForDay($date, null);
        $this->assertCount(2, $result);
    }

    public function testIsNonWorkingDayNullSettings(): void
    {
        $this->assertFalse($this->service->isNonWorkingDay(new \DateTime('2026-03-02'), null));
    }

    public function testIsNonWorkingDayPublicHoliday(): void
    {
        $settings = new AppointmentSettings();
        $settings->setPublicHolidays([
            'holidays' => [
                ['date' => '2026-12-25', 'enabled' => true, 'name' => 'Christmas'],
            ],
        ]);

        $this->assertTrue($this->service->isNonWorkingDay(new \DateTime('2026-12-25'), $settings));
        $this->assertFalse($this->service->isNonWorkingDay(new \DateTime('2026-12-24'), $settings));
    }

    public function testIsNonWorkingDayDisabledHoliday(): void
    {
        $settings = new AppointmentSettings();
        $settings->setPublicHolidays([
            'holidays' => [
                ['date' => '2026-12-25', 'enabled' => false, 'name' => 'Christmas'],
            ],
        ]);

        $this->assertFalse($this->service->isNonWorkingDay(new \DateTime('2026-12-25'), $settings));
    }

    public function testIsNonWorkingDayVacationPeriod(): void
    {
        $settings = new AppointmentSettings();
        $settings->setHolidayDates([
            ['start' => '2026-08-01', 'end' => '2026-08-15', 'recurring' => false],
        ]);

        $this->assertTrue($this->service->isNonWorkingDay(new \DateTime('2026-08-05'), $settings));
        $this->assertTrue($this->service->isNonWorkingDay(new \DateTime('2026-08-01'), $settings));
        $this->assertTrue($this->service->isNonWorkingDay(new \DateTime('2026-08-15'), $settings));
        $this->assertFalse($this->service->isNonWorkingDay(new \DateTime('2026-07-31'), $settings));
        $this->assertFalse($this->service->isNonWorkingDay(new \DateTime('2026-08-16'), $settings));
    }

    public function testIsNonWorkingDayRecurringVacation(): void
    {
        $settings = new AppointmentSettings();
        $settings->setHolidayDates([
            ['start' => '2025-08-01', 'end' => '2025-08-15', 'recurring' => true],
        ]);

        // Should match any year, not just 2025
        $this->assertTrue($this->service->isNonWorkingDay(new \DateTime('2026-08-05'), $settings));
        $this->assertTrue($this->service->isNonWorkingDay(new \DateTime('2027-08-10'), $settings));
    }

    public function testIsNonWorkingDayRecurringYearCrossing(): void
    {
        $settings = new AppointmentSettings();
        $settings->setHolidayDates([
            ['start' => '2025-12-24', 'end' => '2026-01-05', 'recurring' => true],
        ]);

        $this->assertTrue($this->service->isNonWorkingDay(new \DateTime('2026-12-25'), $settings));
        $this->assertTrue($this->service->isNonWorkingDay(new \DateTime('2026-01-03'), $settings));
        $this->assertFalse($this->service->isNonWorkingDay(new \DateTime('2026-01-06'), $settings));
        $this->assertFalse($this->service->isNonWorkingDay(new \DateTime('2026-12-23'), $settings));
    }

    public function testIsNonWorkingDayEmptyVacationDates(): void
    {
        $settings = new AppointmentSettings();
        $settings->setHolidayDates([
            ['start' => '', 'end' => '', 'recurring' => false],
        ]);

        $this->assertFalse($this->service->isNonWorkingDay(new \DateTime('2026-08-05'), $settings));
    }

    public function testGetAvailablePeriodsHolidayReturnsEmpty(): void
    {
        $settings = new AppointmentSettings();
        $settings->setPublicHolidays([
            'holidays' => [
                ['date' => '2026-12-25', 'enabled' => true, 'name' => 'Christmas'],
            ],
        ]);
        $settings->setBusinessHours([
            'thursday' => ['enabled' => true, 'slots' => [['start' => '09:00', 'end' => '17:00']]],
        ]);

        $date = new \DateTime('2026-12-25'); // Thursday
        $periods = $this->service->getAvailablePeriodsForDay($date, $settings);

        $this->assertSame([], $periods);
    }

    public function testFindNextFreeSlotBasic(): void
    {
        $settings = new AppointmentSettings();
        $settings->setBusinessHours([
            'monday' => [
                'enabled' => true,
                'slots' => [['start' => '09:00', 'end' => '12:00']],
            ],
        ]);

        // Use a future Monday so "isToday" doesn't interfere
        $date = new \DateTime('2027-03-01'); // Monday
        $this->service->clearCache();

        $slot = $this->service->findNextFreeSlot($date, $settings, 'de', 15);

        $this->assertNotNull($slot);
        $this->assertArrayHasKey('start', $slot);
        $this->assertArrayHasKey('end', $slot);
        $this->assertSame('09:00', $slot['start']->format('H:i'));
        $this->assertSame('09:15', $slot['end']->format('H:i'));
    }

    public function testFindNextFreeSlotSkipsNonWorkingDay(): void
    {
        $settings = new AppointmentSettings();
        $settings->setBusinessHours([
            'monday' => ['enabled' => false],
            'tuesday' => [
                'enabled' => true,
                'slots' => [['start' => '09:00', 'end' => '12:00']],
            ],
        ]);

        $date = new \DateTime('2027-03-01'); // Monday (disabled)
        $this->service->clearCache();

        $slot = $this->service->findNextFreeSlot($date, $settings, 'de', 15);

        $this->assertNotNull($slot);
        $this->assertSame('2027-03-02', $slot['start']->format('Y-m-d'));
        $this->assertSame('09:00', $slot['start']->format('H:i'));
    }

    public function testFindNextFreeSlotReturnsNullAfter60Attempts(): void
    {
        $settings = new AppointmentSettings();
        // All days disabled via empty business hours with enabled=false
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $bh = [];
        foreach ($days as $day) {
            $bh[$day] = ['enabled' => false];
        }
        $settings->setBusinessHours($bh);

        $date = new \DateTime('2027-01-01');
        $this->service->clearCache();

        $slot = $this->service->findNextFreeSlot($date, $settings, 'de', 15);

        $this->assertNull($slot);
    }

    public function testFindNextFreeSlotNullSettings(): void
    {
        $date = new \DateTime('2027-03-01'); // Monday
        $this->service->clearCache();

        $slot = $this->service->findNextFreeSlot($date, null, 'de', 15);

        $this->assertNotNull($slot);
        $this->assertSame('08:00', $slot['start']->format('H:i'));
        $this->assertSame('08:15', $slot['end']->format('H:i'));
    }
}
