<?php

namespace Manuxi\SuluAppointmentBundle\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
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
    private ?bool $showCalendarEventType = true; // Maybe refers to status?
    private ?bool $limitToEventRange = true;
    private ?string $calendarSlotMinTime = '06:00';
    private ?string $calendarSlotMaxTime = '22:00';
    private ?string $calendarWeekTimeStart = '00:00';
    private ?string $calendarWeekTimeEnd = '23:59';

    // Daily Business Hours: Monday
    private ?string $mondayMorningStart = '08:00';
    private ?string $mondayMorningEnd = '12:00';
    private ?string $mondayAfternoonStart = '13:00';
    private ?string $mondayAfternoonEnd = '17:00';

    // Tuesday
    private ?string $tuesdayMorningStart = '08:00';
    private ?string $tuesdayMorningEnd = '12:00';
    private ?string $tuesdayAfternoonStart = '13:00';
    private ?string $tuesdayAfternoonEnd = '17:00';

    // Wednesday
    private ?string $wednesdayMorningStart = '08:00';
    private ?string $wednesdayMorningEnd = '12:00';
    private ?string $wednesdayAfternoonStart = '13:00';
    private ?string $wednesdayAfternoonEnd = '17:00';

    // Thursday
    private ?string $thursdayMorningStart = '08:00';
    private ?string $thursdayMorningEnd = '12:00';
    private ?string $thursdayAfternoonStart = '13:00';
    private ?string $thursdayAfternoonEnd = '17:00';

    // Friday
    private ?string $fridayMorningStart = '08:00';
    private ?string $fridayMorningEnd = '12:00';
    private ?string $fridayAfternoonStart = '13:00';
    private ?string $fridayAfternoonEnd = '17:00';

    // Saturday
    private ?string $saturdayMorningStart = null;
    private ?string $saturdayMorningEnd = null;
    private ?string $saturdayAfternoonStart = null;
    private ?string $saturdayAfternoonEnd = null;

    // Sunday
    private ?string $sundayMorningStart = null;
    private ?string $sundayMorningEnd = null;
    private ?string $sundayAfternoonStart = null;
    private ?string $sundayAfternoonEnd = null;

    // Visual Settings
    private ?string $eventDisplay = 'auto'; // 'auto' (dots) or 'block' (bars)
    private ?string $statusScheduledColor = '#2196f3'; // Blue
    private ?string $statusConfirmedColor = '#4caf50'; // Green
    private ?string $statusArrivedColor = '#ff9800'; // Orange
    private ?string $statusCancelledColor = '#f44336'; // Red
    private ?string $statusCompletedColor = '#9e9e9e'; // Grey
    private ?string $statusDidNotShowColor = '#795548';

    // Day List Settings
    private ?int $dayListRefreshInterval = 30; // seconds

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
    public function getMondayMorningStart(): ?string
    {
        return $this->mondayMorningStart;
    }
    public function setMondayMorningStart(?string $time): void
    {
        $this->mondayMorningStart = $time;
    }
    public function getMondayMorningEnd(): ?string
    {
        return $this->mondayMorningEnd;
    }
    public function setMondayMorningEnd(?string $time): void
    {
        $this->mondayMorningEnd = $time;
    }
    public function getMondayAfternoonStart(): ?string
    {
        return $this->mondayAfternoonStart;
    }
    public function setMondayAfternoonStart(?string $time): void
    {
        $this->mondayAfternoonStart = $time;
    }
    public function getMondayAfternoonEnd(): ?string
    {
        return $this->mondayAfternoonEnd;
    }
    public function setMondayAfternoonEnd(?string $time): void
    {
        $this->mondayAfternoonEnd = $time;
    }

    public function getTuesdayMorningStart(): ?string
    {
        return $this->tuesdayMorningStart;
    }
    public function setTuesdayMorningStart(?string $time): void
    {
        $this->tuesdayMorningStart = $time;
    }
    public function getTuesdayMorningEnd(): ?string
    {
        return $this->tuesdayMorningEnd;
    }
    public function setTuesdayMorningEnd(?string $time): void
    {
        $this->tuesdayMorningEnd = $time;
    }
    public function getTuesdayAfternoonStart(): ?string
    {
        return $this->tuesdayAfternoonStart;
    }
    public function setTuesdayAfternoonStart(?string $time): void
    {
        $this->tuesdayAfternoonStart = $time;
    }
    public function getTuesdayAfternoonEnd(): ?string
    {
        return $this->tuesdayAfternoonEnd;
    }
    public function setTuesdayAfternoonEnd(?string $time): void
    {
        $this->tuesdayAfternoonEnd = $time;
    }

    public function getWednesdayMorningStart(): ?string
    {
        return $this->wednesdayMorningStart;
    }
    public function setWednesdayMorningStart(?string $time): void
    {
        $this->wednesdayMorningStart = $time;
    }
    public function getWednesdayMorningEnd(): ?string
    {
        return $this->wednesdayMorningEnd;
    }
    public function setWednesdayMorningEnd(?string $time): void
    {
        $this->wednesdayMorningEnd = $time;
    }
    public function getWednesdayAfternoonStart(): ?string
    {
        return $this->wednesdayAfternoonStart;
    }
    public function setWednesdayAfternoonStart(?string $time): void
    {
        $this->wednesdayAfternoonStart = $time;
    }
    public function getWednesdayAfternoonEnd(): ?string
    {
        return $this->wednesdayAfternoonEnd;
    }
    public function setWednesdayAfternoonEnd(?string $time): void
    {
        $this->wednesdayAfternoonEnd = $time;
    }

    public function getThursdayMorningStart(): ?string
    {
        return $this->thursdayMorningStart;
    }
    public function setThursdayMorningStart(?string $time): void
    {
        $this->thursdayMorningStart = $time;
    }
    public function getThursdayMorningEnd(): ?string
    {
        return $this->thursdayMorningEnd;
    }
    public function setThursdayMorningEnd(?string $time): void
    {
        $this->thursdayMorningEnd = $time;
    }
    public function getThursdayAfternoonStart(): ?string
    {
        return $this->thursdayAfternoonStart;
    }
    public function setThursdayAfternoonStart(?string $time): void
    {
        $this->thursdayAfternoonStart = $time;
    }
    public function getThursdayAfternoonEnd(): ?string
    {
        return $this->thursdayAfternoonEnd;
    }
    public function setThursdayAfternoonEnd(?string $time): void
    {
        $this->thursdayAfternoonEnd = $time;
    }

    public function getFridayMorningStart(): ?string
    {
        return $this->fridayMorningStart;
    }
    public function setFridayMorningStart(?string $time): void
    {
        $this->fridayMorningStart = $time;
    }
    public function getFridayMorningEnd(): ?string
    {
        return $this->fridayMorningEnd;
    }
    public function setFridayMorningEnd(?string $time): void
    {
        $this->fridayMorningEnd = $time;
    }
    public function getFridayAfternoonStart(): ?string
    {
        return $this->fridayAfternoonStart;
    }
    public function setFridayAfternoonStart(?string $time): void
    {
        $this->fridayAfternoonStart = $time;
    }
    public function getFridayAfternoonEnd(): ?string
    {
        return $this->fridayAfternoonEnd;
    }
    public function setFridayAfternoonEnd(?string $time): void
    {
        $this->fridayAfternoonEnd = $time;
    }

    public function getSaturdayMorningStart(): ?string
    {
        return $this->saturdayMorningStart;
    }
    public function setSaturdayMorningStart(?string $time): void
    {
        $this->saturdayMorningStart = $time;
    }
    public function getSaturdayMorningEnd(): ?string
    {
        return $this->saturdayMorningEnd;
    }
    public function setSaturdayMorningEnd(?string $time): void
    {
        $this->saturdayMorningEnd = $time;
    }
    public function getSaturdayAfternoonStart(): ?string
    {
        return $this->saturdayAfternoonStart;
    }
    public function setSaturdayAfternoonStart(?string $time): void
    {
        $this->saturdayAfternoonStart = $time;
    }
    public function getSaturdayAfternoonEnd(): ?string
    {
        return $this->saturdayAfternoonEnd;
    }
    public function setSaturdayAfternoonEnd(?string $time): void
    {
        $this->saturdayAfternoonEnd = $time;
    }

    public function getSundayMorningStart(): ?string
    {
        return $this->sundayMorningStart;
    }
    public function setSundayMorningStart(?string $time): void
    {
        $this->sundayMorningStart = $time;
    }
    public function getSundayMorningEnd(): ?string
    {
        return $this->sundayMorningEnd;
    }
    public function setSundayMorningEnd(?string $time): void
    {
        $this->sundayMorningEnd = $time;
    }
    public function getSundayAfternoonStart(): ?string
    {
        return $this->sundayAfternoonStart;
    }
    public function setSundayAfternoonStart(?string $time): void
    {
        $this->sundayAfternoonStart = $time;
    }
    public function getSundayAfternoonEnd(): ?string
    {
        return $this->sundayAfternoonEnd;
    }
    public function setSundayAfternoonEnd(?string $time): void
    {
        $this->sundayAfternoonEnd = $time;
    }

    public function getEventDisplay(): ?string
    {
        return $this->eventDisplay;
    }

    public function setEventDisplay(?string $eventDisplay): void
    {
        $this->eventDisplay = $eventDisplay;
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

}
