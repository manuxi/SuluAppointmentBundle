<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Entity;

use Sulu\Component\Persistence\Model\AuditableInterface;
use Sulu\Component\Persistence\Model\AuditableTrait;

class AppointmentSettings implements AuditableInterface
{
    use AuditableTrait;

    public const RESOURCE_KEY = 'appointment_settings';
    public const FORM_KEY = 'appointment_settings';
    public const SECURITY_CONTEXT = 'sulu.appointment.settings';

    private ?int $id = null;

    // Calendar Settings
    private ?int $calendarStartDay = 1;
    private ?bool $showWeekNumbers = false;
    private ?bool $showWeekends = true;
    private ?int $eventLimitPerDay = 3;
    private ?bool $showCalendarEventTime = true;
    private ?bool $showCalendarEventType = true;
    private ?bool $limitToEventRange = true;
    private ?string $calendarSlotMinTime = '06:00';
    private ?string $calendarSlotMaxTime = '22:00';
    private ?string $calendarWeekTimeStart = '00:00';
    private ?string $calendarWeekTimeEnd = '23:59';

    private ?array $businessHours = null;
    private ?array $publicHolidays = null;
    private ?array $holidayDates = null;

    // Holiday Behavior
    private ?bool $highlightHolidays = true;
    private ?string $holidayColor = '#fce4ec';
    private ?string $holidayBookingRule = 'warning'; // 'allow', 'warning', 'deny'

    // Visual Settings
    private ?string $eventDisplay = 'auto'; // 'auto' (dots) or 'block' (bars)
    private ?string $calendarColorMode = 'status';
    private ?string $statusScheduledColor = '#2196f3'; // Blue
    private ?string $statusConfirmedColor = '#4caf50'; // Green
    private ?string $statusArrivedColor = '#ff9800'; // Orange
    private ?string $statusCancelledColor = '#f44336'; // Red
    private ?string $statusCompletedColor = '#9e9e9e'; // Grey
    private ?string $statusDidNotShowColor = '#795548';

    // Sub-Appointment Status Colors
    private ?string $subStatusScheduledColor = '#2196f3';
    private ?string $subStatusWaitingColor = '#90caf9';
    private ?string $subStatusInTreatmentColor = '#ff9800';
    private ?string $subStatusPausedColor = '#9c27b0';
    private ?string $subStatusCompletedColor = '#4caf50';
    private ?string $subStatusCancelledColor = '#f44336';

    // Day List Settings
    private ?int $dayListRefreshInterval = 30; // seconds

    // Validation
    private ?bool $strictBusinessHours = false;

    // Contact Strategy
    private ?string $contactModeStrategy = 'hybrid';

    // View Configuration
    private ?bool $allowViewChange = true;
    private ?array $allowedViews = ['dayGridMonth', 'timeGridWeek', 'timeGridDay', 'multiMonthThreeMonth'];
    private ?int $multiMonthDuration = 3;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCalendarStartDay(): ?int
    {
        return $this->calendarStartDay;
    }

    public function setCalendarStartDay(?int $calendarStartDay): void
    {
        $this->calendarStartDay = $calendarStartDay;
    }

    public function getShowWeekNumbers(): ?bool
    {
        return $this->showWeekNumbers;
    }

    public function setShowWeekNumbers(?bool $showWeekNumbers): void
    {
        $this->showWeekNumbers = $showWeekNumbers;
    }

    public function getShowWeekends(): ?bool
    {
        return $this->showWeekends;
    }

    public function setShowWeekends(?bool $showWeekends): void
    {
        $this->showWeekends = $showWeekends;
    }

    public function getEventLimitPerDay(): ?int
    {
        return $this->eventLimitPerDay;
    }

    public function setEventLimitPerDay(?int $eventLimitPerDay): void
    {
        $this->eventLimitPerDay = $eventLimitPerDay;
    }

    public function getShowCalendarEventTime(): ?bool
    {
        return $this->showCalendarEventTime;
    }

    public function setShowCalendarEventTime(?bool $showCalendarEventTime): void
    {
        $this->showCalendarEventTime = $showCalendarEventTime;
    }

    public function getShowCalendarEventType(): ?bool
    {
        return $this->showCalendarEventType;
    }

    public function setShowCalendarEventType(?bool $showCalendarEventType): void
    {
        $this->showCalendarEventType = $showCalendarEventType;
    }

    public function getLimitToEventRange(): ?bool
    {
        return $this->limitToEventRange;
    }

    public function setLimitToEventRange(?bool $limitToEventRange): void
    {
        $this->limitToEventRange = $limitToEventRange;
    }

    public function getCalendarWeekTimeStart(): ?string
    {
        return $this->calendarWeekTimeStart;
    }

    public function setCalendarWeekTimeStart(?string $calendarWeekTimeStart): void
    {
        $this->calendarWeekTimeStart = $calendarWeekTimeStart;
    }

    public function getCalendarWeekTimeEnd(): ?string
    {
        return $this->calendarWeekTimeEnd;
    }

    public function setCalendarWeekTimeEnd(?string $calendarWeekTimeEnd): void
    {
        $this->calendarWeekTimeEnd = $calendarWeekTimeEnd;
    }

    public function getCalendarSlotMinTime(): ?string
    {
        return $this->calendarSlotMinTime;
    }

    public function setCalendarSlotMinTime(?string $time): void
    {
        $this->calendarSlotMinTime = $time;
    }

    public function getCalendarSlotMaxTime(): ?string
    {
        return $this->calendarSlotMaxTime;
    }

    public function setCalendarSlotMaxTime(?string $time): void
    {
        $this->calendarSlotMaxTime = $time;
    }

    public function getBusinessHours(): ?array
    {
        return $this->businessHours;
    }

    public function setBusinessHours(?array $businessHours): self
    {
        $this->businessHours = $businessHours;
        return $this;
    }

    public function getPublicHolidays(): ?array
    {
        return $this->publicHolidays;
    }

    public function setPublicHolidays(?array $publicHolidays): self
    {
        $this->publicHolidays = $publicHolidays;
        return $this;
    }

    public function getHolidayDates(): ?array
    {
        return $this->holidayDates;
    }

    public function setHolidayDates(?array $holidayDates): self
    {
        $this->holidayDates = $holidayDates;
        return $this;
    }

    public function getHighlightHolidays(): ?bool
    {
        return $this->highlightHolidays;
    }

    public function setHighlightHolidays(?bool $highlight): self
    {
        $this->highlightHolidays = $highlight;
        return $this;
    }

    public function getHolidayColor(): ?string
    {
        return $this->holidayColor;
    }

    public function setHolidayColor(?string $color): void
    {
        $this->holidayColor = $color;
    }

    public function getHolidayBookingRule(): ?string
    {
        return $this->holidayBookingRule;
    }

    public function setHolidayBookingRule(?string $rule): void
    {
        $this->holidayBookingRule = $rule;
    }

    public function getEventDisplay(): ?string
    {
        return $this->eventDisplay;
    }

    public function setEventDisplay(?string $eventDisplay): void
    {
        $this->eventDisplay = $eventDisplay;
    }

    public function getCalendarColorMode(): ?string
    {
        return $this->calendarColorMode;
    }

    public function setCalendarColorMode(?string $calendarColorMode): void
    {
        $this->calendarColorMode = $calendarColorMode;
    }

    public function getStatusScheduledColor(): ?string
    {
        return $this->statusScheduledColor;
    }

    public function setStatusScheduledColor(?string $color): void
    {
        $this->statusScheduledColor = $color;
    }

    public function getStatusConfirmedColor(): ?string
    {
        return $this->statusConfirmedColor;
    }

    public function setStatusConfirmedColor(?string $color): void
    {
        $this->statusConfirmedColor = $color;
    }

    public function getStatusArrivedColor(): ?string
    {
        return $this->statusArrivedColor;
    }

    public function setStatusArrivedColor(?string $color): void
    {
        $this->statusArrivedColor = $color;
    }

    public function getStatusCancelledColor(): ?string
    {
        return $this->statusCancelledColor;
    }

    public function setStatusCancelledColor(?string $color): void
    {
        $this->statusCancelledColor = $color;
    }

    public function getStatusCompletedColor(): ?string
    {
        return $this->statusCompletedColor;
    }

    public function setStatusCompletedColor(?string $color): void
    {
        $this->statusCompletedColor = $color;
    }

    public function getStatusDidNotShowColor(): ?string
    {
        return $this->statusDidNotShowColor;
    }

    public function setStatusDidNotShowColor(?string $color): void
    {
        $this->statusDidNotShowColor = $color;
    }

    public function getDayListRefreshInterval(): ?int
    {
        return $this->dayListRefreshInterval;
    }

    public function setDayListRefreshInterval(?int $interval): void
    {
        $this->dayListRefreshInterval = $interval;
    }

    public function getAllowViewChange(): ?bool
    {
        return $this->allowViewChange;
    }

    public function setAllowViewChange(?bool $allowViewChange): void
    {
        $this->allowViewChange = $allowViewChange;
    }

    public function getAllowedViews(): ?array
    {
        return $this->allowedViews;
    }

    public function setAllowedViews(?array $allowedViews): void
    {
        $this->allowedViews = $allowedViews;
    }

    public function getMultiMonthDuration(): ?int
    {
        return $this->multiMonthDuration;
    }

    public function setMultiMonthDuration(?int $multiMonthDuration): void
    {
        $this->multiMonthDuration = $multiMonthDuration;
    }

    public function getSubStatusScheduledColor(): ?string
    {
        return $this->subStatusScheduledColor;
    }

    public function setSubStatusScheduledColor(?string $color): void
    {
        $this->subStatusScheduledColor = $color;
    }

    public function getSubStatusWaitingColor(): ?string
    {
        return $this->subStatusWaitingColor;
    }

    public function setSubStatusWaitingColor(?string $color): void
    {
        $this->subStatusWaitingColor = $color;
    }

    public function getSubStatusInTreatmentColor(): ?string
    {
        return $this->subStatusInTreatmentColor;
    }

    public function setSubStatusInTreatmentColor(?string $color): void
    {
        $this->subStatusInTreatmentColor = $color;
    }

    public function getSubStatusPausedColor(): ?string
    {
        return $this->subStatusPausedColor;
    }

    public function setSubStatusPausedColor(?string $color): void
    {
        $this->subStatusPausedColor = $color;
    }

    public function getSubStatusCompletedColor(): ?string
    {
        return $this->subStatusCompletedColor;
    }

    public function setSubStatusCompletedColor(?string $color): void
    {
        $this->subStatusCompletedColor = $color;
    }

    public function getSubStatusCancelledColor(): ?string
    {
        return $this->subStatusCancelledColor;
    }

    public function setSubStatusCancelledColor(?string $color): void
    {
        $this->subStatusCancelledColor = $color;
    }

    public function getStrictBusinessHours(): ?bool
    {
        return $this->strictBusinessHours;
    }

    public function setStrictBusinessHours(?bool $strict): void
    {
        $this->strictBusinessHours = $strict;
    }

    public function getContactModeStrategy(): ?string
    {
        return $this->contactModeStrategy;
    }

    public function setContactModeStrategy(?string $strategy): void
    {
        $this->contactModeStrategy = $strategy;
    }
}