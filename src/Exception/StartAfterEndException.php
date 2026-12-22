<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Exception;

class StartAfterEndException extends \InvalidArgumentException implements AppointmentExceptionInterface
{
    public function getMessageTranslationKey(): string
    {
        return 'sulu_appointment.errors.start_after_end';
    }

    public function getMessageTranslationParameters(): array
    {
        return [];
    }
}