<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Exception;

use Sulu\Component\Rest\Exception\TranslationErrorMessageExceptionInterface;

/**
 * Marker for the bundle's own domain exceptions.
 *
 * Only exceptions implementing this interface are turned into a JSON error
 * response by the ApiExceptionSubscriber. Every other exception is left to
 * Symfony's and Sulu's regular error handling (security, logging, error format).
 */
interface AppointmentExceptionInterface extends TranslationErrorMessageExceptionInterface
{
}
