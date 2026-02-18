<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use Symfony\Component\HttpFoundation\RequestStack;

class AppointmentDefaults
{
    public function __construct(
        private RequestStack $requestStack,
        private EntityManagerInterface $em,
        private AppointmentRepository $appointmentRepository,
    ) {
    }

    public function getDefaultStart(): string
    {
        $date = $this->getDateFromRequest();
        $locale = $this->getLocaleFromRequest();
        $nextSlot = $this->findNextFreeSlot($date, $locale);

        return $nextSlot['start']->format('c');
    }

    public function getDefaultEnd(): string
    {
        $date = $this->getDateFromRequest();
        $locale = $this->getLocaleFromRequest();
        $nextSlot = $this->findNextFreeSlot($date, $locale);

        return $nextSlot['end']->format('c');
    }

    private function getDateFromRequest(): \DateTime
    {
        $request = $this->requestStack->getCurrentRequest();

        if ($request) {
            $dateParam = $request->query->get('date');
            if ($dateParam) {
                try {
                    return new \DateTime($dateParam);
                } catch (\Exception $e) {
                }
            }
        }

        return new \DateTime();
    }

    private function getLocaleFromRequest(): string
    {
        $request = $this->requestStack->getCurrentRequest();

        return $request ? $request->query->get('locale', 'de') : 'de';
    }

    private function findNextFreeSlot(\DateTime $date, string $locale, int $durationMinutes = 15): array
    {
        $settings = $this->em->getRepository(AppointmentSettings::class)->findOneBy([]);

        if ($this->isNonWorkingDay($date, $settings)) {
            $fallbackStart = (clone $date)->setTime(9, 0, 0);

            return [
                'start' => $fallbackStart,
                'end' => (clone $fallbackStart)->modify("+{$durationMinutes} minutes"),
            ];
        }

        $dayOfWeek = strtolower($date->format('l'));
        $businessHours = $this->getBusinessHoursForDay($settings, $dayOfWeek);

        if (empty($businessHours)) {
            $fallbackStart = (clone $date)->setTime(9, 0, 0);

            return [
                'start' => $fallbackStart,
                'end' => (clone $fallbackStart)->modify("+{$durationMinutes} minutes"),
            ];
        }

        $dayStart = (clone $date)->setTime(0, 0, 0);
        $dayEnd = (clone $date)->setTime(23, 59, 59);

        $existingAppointments = $this->appointmentRepository->findForCalendar($locale, $dayStart, $dayEnd);
        $bookedSlots = [];

        foreach ($existingAppointments as $appointment) {
            $content = $this->findBestContent($appointment, $locale);
            if ($content && $content->getStart() && $content->getEnd()) {
                $bookedSlots[] = [
                    'start' => $content->getStart(),
                    'end' => $content->getEnd(),
                ];
            }
        }

        return $this->calculateNextFreeSlot($date, $businessHours, $bookedSlots, $durationMinutes);
    }

    private function findBestContent($appointment, string $locale): ?AppointmentDimensionContent
    {
        $draft = $appointment->getDimensionContents()->filter(function (AppointmentDimensionContent $c) use ($locale) {
            return $c->getLocale() === $locale && $c->getStage() === 'draft';
        })->first() ?: null;

        if ($draft) {
            return $draft;
        }

        return $appointment->getDimensionContents()->filter(function (AppointmentDimensionContent $c) use ($locale) {
            return $c->getLocale() === $locale && $c->getStage() === 'live';
        })->first() ?: null;
    }

    private function getBusinessHoursForDay(?AppointmentSettings $settings, string $dayOfWeek): array
    {
        $fallback = [['start' => '08:00', 'end' => '12:00'], ['start' => '13:00', 'end' => '17:00']];

        if (!$settings) {
            return $fallback;
        }

        $businessHours = $settings->getBusinessHours();
        if (!$businessHours || !isset($businessHours[$dayOfWeek])) {
            return $fallback;
        }

        $dayConfig = $businessHours[$dayOfWeek];

        if (!($dayConfig['enabled'] ?? false)) {
            return [];
        }

        return $dayConfig['slots'] ?? $fallback;
    }

    private function isNonWorkingDay(\DateTime $date, ?AppointmentSettings $settings): bool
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

                if ($period['recurring'] ?? false) {
                    $startMd = substr($start, 5);
                    $endMd = substr($end, 5);
                    $dateMd = $date->format('m-d');

                    if ($dateMd >= $startMd && $dateMd <= $endMd) {
                        return true;
                    }
                } elseif ($dateStr >= $start && $dateStr <= $end) {
                    return true;
                }
            }
        }

        return false;
    }

    private function calculateNextFreeSlot(\DateTime $date, array $businessHours, array $bookedSlots, int $durationMinutes): array
    {
        $now = new \DateTime();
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
                        $slotStart = clone $booked['end'];
                        break;
                    }
                }

                if (!$hasConflict) {
                    return ['start' => $slotStart, 'end' => $slotEnd];
                }
            }
        }

        $fallbackStart = (clone $date)->setTime(
            (int) explode(':', $businessHours[0]['start'])[0],
            (int) explode(':', $businessHours[0]['start'])[1]
        );

        return [
            'start' => $fallbackStart,
            'end' => (clone $fallbackStart)->modify("+{$durationMinutes} minutes"),
        ];
    }
}