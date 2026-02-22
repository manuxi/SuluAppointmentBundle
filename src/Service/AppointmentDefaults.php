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
        private AvailableTimeService $availableTimeService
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
        $nextSlot = $this->availableTimeService->findNextFreeSlot($date, $settings, $locale, $durationMinutes);

        if (!$nextSlot) {
            // Ultimate fallback if no slots found at all
            $fallbackStart = (clone $date)->setTime(9, 0, 0);
            return [
                'start' => $fallbackStart,
                'end' => (clone $fallbackStart)->modify("+{$durationMinutes} minutes"),
            ];
        }

        return $nextSlot;
    }
}