<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Service;

use DateTime;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use Sulu\Content\Domain\Model\DimensionContentInterface;

class AvailableTimeService
{
    public function __construct(
        private AppointmentRepository $repository
    ) {
    }

    /**
     * In-memory cache for available time slots per day.

     * @var array<string, array>
     */
    private array $cache = [];

    /**
     * Gets the active business hour periods for a given day, 
     * factoring in holidays and vacations.
     * 
     * @param DateTime $date
     * @param AppointmentSettings|null $settings
     * @return array
     */
    public function getAvailablePeriodsForDay(DateTime $date, ?AppointmentSettings $settings): array
    {
        $dateStr = $date->format('Y-m-d');
        if (isset($this->cache[$dateStr])) {
            return $this->cache[$dateStr];
        }

        // Weekday check: 6 = Saturday, 0/7 = Sunday
        $phpDayOfWeek = (int) $date->format('w'); // 0=Sun, 6=Sat
        $isWeekend = ($phpDayOfWeek === 0 || $phpDayOfWeek === 6);

        if (!$settings) {
            // No settings at all: only return fallback for weekdays
            if ($isWeekend) {
                $this->cache[$dateStr] = [];
                return [];
            }
            $fallback = [['start' => '08:00', 'end' => '12:00'], ['start' => '13:00', 'end' => '17:00']];
            $this->cache[$dateStr] = $fallback;
            return $fallback;
        }

        if ($this->isNonWorkingDay($date, $settings)) {
            $this->cache[$dateStr] = [];
            return [];
        }

        $dayOfWeek = strtolower($date->format('l'));
        $businessHours = $settings->getBusinessHours();

        if (!$businessHours || !isset($businessHours[$dayOfWeek])) {
            // No business hours configured: only return fallback for weekdays
            if ($isWeekend) {
                $this->cache[$dateStr] = [];
                return [];
            }
            $fallback = [['start' => '08:00', 'end' => '12:00'], ['start' => '13:00', 'end' => '17:00']];
            $this->cache[$dateStr] = $fallback;
            return $fallback;
        }

        $dayConfig = $businessHours[$dayOfWeek];
        if (!($dayConfig['enabled'] ?? false)) {
            $this->cache[$dateStr] = [];
            return [];
        }

        $periods = $dayConfig['slots'] ?? [];
        $this->cache[$dateStr] = $periods;
        return $periods;
    }

    /**
     * Clears the internal cache, useful if settings change mid-request.
     */
    public function clearCache(): void
    {
        $this->cache = [];
    }

    /**
     * Checks if a date falls onto a public holiday or a vacation period.
     * 
     * @param DateTime $date
     * @param AppointmentSettings $settings
     * @return bool
     */
    public function isNonWorkingDay(DateTime $date, ?AppointmentSettings $settings): bool
    {
        if (!$settings) {
            return false;
        }

        $dateStr = $date->format('Y-m-d');

        $publicHolidays = $settings->getPublicHolidays();
        if ($publicHolidays && !empty($publicHolidays['holidays'])) {
            foreach ($publicHolidays['holidays'] as $holiday) {
                if (($holiday['enabled'] ?? false) && ($holiday['date'] ?? '') === $dateStr) {
                    return true;
                }
            }
        }

        $holidayDates = $settings->getHolidayDates();
        if ($holidayDates) {
            foreach ($holidayDates as $period) {
                $start = $period['start'] ?? '';
                $end = $period['end'] ?? '';

                if (empty($start) || empty($end)) {
                    continue;
                }

                if ($period['recurring'] ?? false) {
                    // Extract MM-DD to allow crossing years (e.g. 12-24 to 01-05)
                    $startMd = substr($start, 5);
                    $endMd = substr($end, 5);
                    $dateMd = $date->format('m-d');

                    if ($startMd <= $endMd) {
                        if ($dateMd >= $startMd && $dateMd <= $endMd) {
                            return true;
                        }
                    } else {
                        // Vacation crosses new year (e.g. Dec 24 to Jan 05)
                        if ($dateMd >= $startMd || $dateMd <= $endMd) {
                            return true;
                        }
                    }
                } elseif ($dateStr >= $start && $dateStr <= $end) {
                    return true;
                }
            }
        }

        return false;
    }

    public function findNextFreeSlot(DateTime $date, ?AppointmentSettings $settings, string $locale, int $durationMinutes, int $attempts = 0): ?array
    {
        // Prevent infinite loop if settings are utterly broken
        if ($attempts > 60) {
            return null; // Could not find a slot within 60 days
        }

        $businessHours = $this->getAvailablePeriodsForDay($date, $settings);

        // If no business hours (e.g. weekend, holiday, disabled day), try next day
        if (empty($businessHours)) {
            $nextDay = (clone $date)->modify('+1 day')->setTime(0, 0, 0);
            return $this->findNextFreeSlot($nextDay, $settings, $locale, $durationMinutes, $attempts + 1);
        }

        $dayStart = (clone $date)->setTime(0, 0, 0);
        $dayEnd = (clone $date)->setTime(23, 59, 59);

        // Exclude cancelled and deleted appointments
        $existingAppointments = $this->repository->findForCalendar($locale, $dayStart, $dayEnd);
        $bookedSlots = [];

        foreach ($existingAppointments as $appointment) {
            $content = $this->findBestContent($appointment, $locale);
            if ($content && $content->getStart() && $content->getEnd()) {
                if (in_array($content->getStatus(), ['cancelled', 'deleted'])) {
                    continue; // Skip these, slot is free
                }
                $bookedSlots[] = [
                    'start' => $content->getStart(),
                    'end' => $content->getEnd(),
                ];
            }
        }

        $now = new DateTime();
        $isToday = $date->format('Y-m-d') === $now->format('Y-m-d');

        foreach ($businessHours as $period) {
            $periodStart = (clone $date)->setTime(
                (int) explode(':', $period['start'])[0],
                (int) explode(':', $period['start'])[1]
            );
            $periodEnd = (clone $date)->setTime(
                (int) explode(':', $period['end'])[0],
                (int) explode(':', $period['end'])[1]
            );

            $slotStart = clone $periodStart;

            if ($isToday && $slotStart < $now) {
                // Adjust start time to the next 15 min block past "now"
                $minutes = (int) $now->format('i');
                $roundedMinutes = (int) (ceil($minutes / 15) * 15);
                if ($roundedMinutes >= 60) {
                    $slotStart = (clone $now)->setTime((int) $now->format('H') + 1, 0, 0);
                } else {
                    $slotStart = (clone $now)->setTime((int) $now->format('H'), $roundedMinutes, 0);
                }

                if ($slotStart < $periodStart) {
                    $slotStart = clone $periodStart;
                }
            }

            while ($slotStart < $periodEnd) {
                $slotEnd = (clone $slotStart)->modify("+{$durationMinutes} minutes");

                if ($slotEnd > $periodEnd) {
                    break;
                }

                $hasConflict = false;
                foreach ($bookedSlots as $booked) {
                    if ($slotStart < $booked['end'] && $slotEnd > $booked['start']) {
                        $hasConflict = true;

                        // Push slotStart to the end of the booked appointment
                        $slotStart = new DateTime($booked['end']->format('Y-m-d H:i:s'));

                        // Round UP to the next 15-minute grid to maintain clean scheduling
                        $minutes = (int) $slotStart->format('i');
                        if ($minutes % 15 !== 0) {
                            $roundedMinutes = (int) (ceil($minutes / 15) * 15);
                            if ($roundedMinutes >= 60) {
                                $slotStart->setTime((int) $slotStart->format('H') + 1, 0, 0);
                            } else {
                                $slotStart->setTime((int) $slotStart->format('H'), $roundedMinutes, 0);
                            }
                        }
                        break;
                    }
                }

                if (!$hasConflict) {
                    return ['start' => $slotStart, 'end' => $slotEnd];
                }
            }
        }

        // If we reach here, the day is full. Jump to next day.
        $nextDay = (clone $date)->modify('+1 day')->setTime(0, 0, 0);
        return $this->findNextFreeSlot($nextDay, $settings, $locale, $durationMinutes, $attempts + 1);
    }

    public function findBestContent(Appointment $appointment, string $locale): ?AppointmentDimensionContent
    {
        $draft = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
        if ($draft) {
            return $draft;
        }

        return $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);
    }

    public function findContent(Appointment $appointment, string $locale, string $stage): ?AppointmentDimensionContent
    {
        return $appointment->getDimensionContents()->filter(function (AppointmentDimensionContent $c) use ($locale, $stage) {
            return $c->getLocale() === $locale && $c->getStage() === $stage;
        })->first() ?: null;
    }
}
