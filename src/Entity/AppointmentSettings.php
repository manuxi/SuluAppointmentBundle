<?php

namespace Manuxi\SuluAppointmentBundle\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Sulu\Component\Persistence\Model\AuditableInterface;
use Sulu\Component\Persistence\Model\AuditableTrait;

#[ORM\Entity]
#[ORM\Table(name: 'app_appointment_settings')]
class AppointmentSettings implements AuditableInterface
{
    use AuditableTrait;

    public const RESOURCE_KEY = 'appointment_settings';
    public const FORM_KEY = 'appointment_settings';
    public const SECURITY_CONTEXT = 'sulu.appointment.settings';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    // Calendar Settings
    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    private ?int $calendarStartDay = 1;

    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $showWeekNumbers = false;

    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $showWeekends = true;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    private ?int $eventLimitPerDay = 3;

    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $showCalendarEventTime = true;

    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $showCalendarEventType = true; // Maybe refers to status?

    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $limitToEventRange = true;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $calendarWeekTimeStart = '00:00';

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $calendarWeekTimeEnd = '23:59';

    // Visual Settings
    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $eventDisplay = 'auto'; // 'auto' (dots) or 'block' (bars)

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $statusScheduledColor = '#2196f3'; // Blue

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $statusConfirmedColor = '#4caf50'; // Green

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $statusArrivedColor = '#ff9800'; // Orange

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $statusCancelledColor = '#f44336'; // Red

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $statusCompletedColor = '#9e9e9e'; // Grey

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
}
