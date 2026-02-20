<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Exception;

use Sulu\Component\Rest\Exception\TranslationErrorMessageExceptionInterface;

class StartAfterEndException extends \InvalidArgumentException implements TranslationErrorMessageExceptionInterface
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