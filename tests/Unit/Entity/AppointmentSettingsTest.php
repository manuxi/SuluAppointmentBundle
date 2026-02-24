<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Entity;

use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings
 */
class AppointmentSettingsTest extends TestCase
{
    private AppointmentSettings $settings;

    protected function setUp(): void
    {
        $this->settings = new AppointmentSettings();
    }

    public function testConstants(): void
    {
        $this->assertSame('appointment_settings', AppointmentSettings::RESOURCE_KEY);
        $this->assertSame('appointment_settings', AppointmentSettings::FORM_KEY);
        $this->assertSame('sulu.appointment.settings', AppointmentSettings::SECURITY_CONTEXT);
    }

    public function testIdIsNullByDefault(): void
    {
        $this->assertNull($this->settings->getId());
    }

    public function testDefaultCalendarSettings(): void
    {
        $this->assertSame(1, $this->settings->getCalendarStartDay());
        $this->assertFalse($this->settings->getShowWeekNumbers());
        $this->assertTrue($this->settings->getShowWeekends());
        $this->assertSame(3, $this->settings->getEventLimitPerDay());
        $this->assertTrue($this->settings->getShowCalendarEventTime());
        $this->assertTrue($this->settings->getShowCalendarEventType());
        $this->assertTrue($this->settings->getLimitToEventRange());
        $this->assertSame('06:00', $this->settings->getCalendarSlotMinTime());
        $this->assertSame('22:00', $this->settings->getCalendarSlotMaxTime());
        $this->assertSame('00:00', $this->settings->getCalendarWeekTimeStart());
        $this->assertSame('23:59', $this->settings->getCalendarWeekTimeEnd());
    }

    public function testDefaultArrayFields(): void
    {
        $this->assertNull($this->settings->getBusinessHours());
        $this->assertNull($this->settings->getPublicHolidays());
        $this->assertNull($this->settings->getHolidayDates());
    }

    public function testDefaultVisualSettings(): void
    {
        $this->assertSame('auto', $this->settings->getEventDisplay());
        $this->assertSame('status', $this->settings->getCalendarColorMode());
    }

    public function testDefaultStatusColors(): void
    {
        $this->assertSame('#2196f3', $this->settings->getStatusScheduledColor());
        $this->assertSame('#4caf50', $this->settings->getStatusConfirmedColor());
        $this->assertSame('#ff9800', $this->settings->getStatusArrivedColor());
        $this->assertSame('#f44336', $this->settings->getStatusCancelledColor());
        $this->assertSame('#9e9e9e', $this->settings->getStatusCompletedColor());
        $this->assertSame('#795548', $this->settings->getStatusDidNotShowColor());
    }

    public function testDefaultSubStatusColors(): void
    {
        $this->assertSame('#2196f3', $this->settings->getSubStatusScheduledColor());
        $this->assertSame('#90caf9', $this->settings->getSubStatusWaitingColor());
        $this->assertSame('#ff9800', $this->settings->getSubStatusInTreatmentColor());
        $this->assertSame('#9c27b0', $this->settings->getSubStatusPausedColor());
        $this->assertSame('#4caf50', $this->settings->getSubStatusCompletedColor());
        $this->assertSame('#f44336', $this->settings->getSubStatusCancelledColor());
    }

    public function testDefaultOtherSettings(): void
    {
        $this->assertSame(30, $this->settings->getDayListRefreshInterval());
        $this->assertFalse($this->settings->getStrictBusinessHours());
        $this->assertTrue($this->settings->getAllowViewChange());
        $this->assertSame(['dayGridMonth', 'timeGridWeek', 'timeGridDay', 'multiMonthThreeMonth'], $this->settings->getAllowedViews());
        $this->assertSame(3, $this->settings->getMultiMonthDuration());
    }

    public function testSetCalendarStartDay(): void
    {
        $this->settings->setCalendarStartDay(0);
        $this->assertSame(0, $this->settings->getCalendarStartDay());
    }

    public function testSetShowWeekNumbers(): void
    {
        $this->settings->setShowWeekNumbers(true);
        $this->assertTrue($this->settings->getShowWeekNumbers());
    }

    public function testSetShowWeekends(): void
    {
        $this->settings->setShowWeekends(false);
        $this->assertFalse($this->settings->getShowWeekends());
    }

    public function testSetEventLimitPerDay(): void
    {
        $this->settings->setEventLimitPerDay(5);
        $this->assertSame(5, $this->settings->getEventLimitPerDay());
    }

    public function testSetShowCalendarEventTime(): void
    {
        $this->settings->setShowCalendarEventTime(false);
        $this->assertFalse($this->settings->getShowCalendarEventTime());
    }

    public function testSetShowCalendarEventType(): void
    {
        $this->settings->setShowCalendarEventType(false);
        $this->assertFalse($this->settings->getShowCalendarEventType());
    }

    public function testSetLimitToEventRange(): void
    {
        $this->settings->setLimitToEventRange(false);
        $this->assertFalse($this->settings->getLimitToEventRange());
    }

    public function testSetCalendarSlotMinTime(): void
    {
        $this->settings->setCalendarSlotMinTime('08:00');
        $this->assertSame('08:00', $this->settings->getCalendarSlotMinTime());
    }

    public function testSetCalendarSlotMaxTime(): void
    {
        $this->settings->setCalendarSlotMaxTime('20:00');
        $this->assertSame('20:00', $this->settings->getCalendarSlotMaxTime());
    }

    public function testSetCalendarWeekTimeStart(): void
    {
        $this->settings->setCalendarWeekTimeStart('07:00');
        $this->assertSame('07:00', $this->settings->getCalendarWeekTimeStart());
    }

    public function testSetCalendarWeekTimeEnd(): void
    {
        $this->settings->setCalendarWeekTimeEnd('20:00');
        $this->assertSame('20:00', $this->settings->getCalendarWeekTimeEnd());
    }

    public function testSetBusinessHours(): void
    {
        $hours = [['daysOfWeek' => [1, 2, 3], 'startTime' => '09:00', 'endTime' => '17:00']];
        $result = $this->settings->setBusinessHours($hours);
        $this->assertSame($this->settings, $result);
        $this->assertSame($hours, $this->settings->getBusinessHours());
    }

    public function testSetBusinessHoursNull(): void
    {
        $this->settings->setBusinessHours([]);
        $this->settings->setBusinessHours(null);
        $this->assertNull($this->settings->getBusinessHours());
    }

    public function testSetPublicHolidays(): void
    {
        $holidays = ['2026-12-25', '2026-12-26'];
        $result = $this->settings->setPublicHolidays($holidays);
        $this->assertSame($this->settings, $result);
        $this->assertSame($holidays, $this->settings->getPublicHolidays());
    }

    public function testSetHolidayDates(): void
    {
        $dates = ['2026-01-01', '2026-05-01'];
        $result = $this->settings->setHolidayDates($dates);
        $this->assertSame($this->settings, $result);
        $this->assertSame($dates, $this->settings->getHolidayDates());
    }

    public function testSetEventDisplay(): void
    {
        $this->settings->setEventDisplay('block');
        $this->assertSame('block', $this->settings->getEventDisplay());
    }

    public function testSetCalendarColorMode(): void
    {
        $this->settings->setCalendarColorMode('resource');
        $this->assertSame('resource', $this->settings->getCalendarColorMode());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function statusColorProvider(): array
    {
        return [
            'scheduled' => ['StatusScheduledColor', '#000000'],
            'confirmed' => ['StatusConfirmedColor', '#111111'],
            'arrived' => ['StatusArrivedColor', '#222222'],
            'cancelled' => ['StatusCancelledColor', '#333333'],
            'completed' => ['StatusCompletedColor', '#444444'],
            'didNotShow' => ['StatusDidNotShowColor', '#555555'],
        ];
    }

    #[DataProvider('statusColorProvider')]
    public function testSetStatusColor(string $property, string $color): void
    {
        $setter = 'set' . $property;
        $getter = 'get' . $property;

        $this->settings->$setter($color);
        $this->assertSame($color, $this->settings->$getter());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function subStatusColorProvider(): array
    {
        return [
            'scheduled' => ['SubStatusScheduledColor', '#aaa000'],
            'waiting' => ['SubStatusWaitingColor', '#bbb000'],
            'inTreatment' => ['SubStatusInTreatmentColor', '#ccc000'],
            'paused' => ['SubStatusPausedColor', '#ddd000'],
            'completed' => ['SubStatusCompletedColor', '#eee000'],
            'cancelled' => ['SubStatusCancelledColor', '#fff000'],
        ];
    }

    #[DataProvider('subStatusColorProvider')]
    public function testSetSubStatusColor(string $property, string $color): void
    {
        $setter = 'set' . $property;
        $getter = 'get' . $property;

        $this->settings->$setter($color);
        $this->assertSame($color, $this->settings->$getter());
    }

    public function testSetDayListRefreshInterval(): void
    {
        $this->settings->setDayListRefreshInterval(60);
        $this->assertSame(60, $this->settings->getDayListRefreshInterval());
    }

    public function testSetStrictBusinessHours(): void
    {
        $this->settings->setStrictBusinessHours(true);
        $this->assertTrue($this->settings->getStrictBusinessHours());
    }

    public function testSetAllowViewChange(): void
    {
        $this->settings->setAllowViewChange(false);
        $this->assertFalse($this->settings->getAllowViewChange());
    }

    public function testSetAllowedViews(): void
    {
        $views = ['dayGridMonth', 'timeGridDay'];
        $this->settings->setAllowedViews($views);
        $this->assertSame($views, $this->settings->getAllowedViews());
    }

    public function testSetAllowedViewsNull(): void
    {
        $this->settings->setAllowedViews(null);
        $this->assertNull($this->settings->getAllowedViews());
    }

    public function testSetMultiMonthDuration(): void
    {
        $this->settings->setMultiMonthDuration(6);
        $this->assertSame(6, $this->settings->getMultiMonthDuration());
    }

    public function testSetNullableIntFields(): void
    {
        $this->settings->setCalendarStartDay(null);
        $this->assertNull($this->settings->getCalendarStartDay());

        $this->settings->setEventLimitPerDay(null);
        $this->assertNull($this->settings->getEventLimitPerDay());

        $this->settings->setDayListRefreshInterval(null);
        $this->assertNull($this->settings->getDayListRefreshInterval());

        $this->settings->setMultiMonthDuration(null);
        $this->assertNull($this->settings->getMultiMonthDuration());
    }
}
