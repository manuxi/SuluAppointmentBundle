<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Exception;

use Sulu\Component\Rest\Exception\TranslationErrorMessageExceptionInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AppointmentCollisionException extends ConflictHttpException implements TranslationErrorMessageExceptionInterface
{
    public function getMessageTranslationKey(): string
    {
        return 'sulu_appointment.errors.collision';
    }

    public function getMessageTranslationParameters(): array
    {
        return [];
    }
}