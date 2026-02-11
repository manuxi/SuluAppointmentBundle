<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Service;

class AppointmentDefaults
{
    public function getDefaultStart(): string
    {
        $now = new \DateTime();
        $minutes = (int) $now->format('i');
        $remainder = $minutes % 15;

        if ($remainder > 0) {
            $now->modify('+' . (15 - $remainder) . ' minutes');
        }

        $now->setTime((int) $now->format('H'), (int) $now->format('i'), 0);

        return $now->format('c');
    }

    public function getDefaultEnd(): string
    {
        $now = new \DateTime();
        $minutes = (int) $now->format('i');
        $remainder = $minutes % 15;

        if ($remainder > 0) {
            $now->modify('+' . (15 - $remainder) . ' minutes');
        }

        $now->modify('+15 minutes');
        $now->setTime((int) $now->format('H'), (int) $now->format('i'), 0);

        return $now->format('c');
    }
}