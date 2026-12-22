<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\EventSubscriber;

use Manuxi\SuluAppointmentBundle\Exception\AppointmentExceptionInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Turns the bundle's own domain exceptions (collision, start after end) into a
 * JSON response with a translated detail message.
 *
 * Every other exception is left untouched, so Symfony's security listener
 * (401/403), the error logger and Sulu's error format keep working for the
 * whole admin API.
 *
 * The priority is below the security exception listener (1) and the error
 * logger (0), but above Symfony's error controller (-128): the bundle's own
 * exceptions are still logged.
 */
class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public const PRIORITY = -1;

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => ['onKernelException', self::PRIORITY],
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if (!$exception instanceof AppointmentExceptionInterface) {
            return;
        }

        if (!str_starts_with($event->getRequest()->getPathInfo(), '/admin/api/')) {
            return;
        }

        // Own exceptions without an HTTP status are validation errors (e.g. end before start).
        $statusCode = $exception instanceof HttpExceptionInterface
            ? $exception->getStatusCode()
            : Response::HTTP_BAD_REQUEST;

        $detail = $this->translator->trans(
            $exception->getMessageTranslationKey(),
            $exception->getMessageTranslationParameters(),
            'admin'
        );

        $event->setResponse(new JsonResponse([
            'code' => $statusCode,
            'message' => $exception->getMessage() ?: (Response::$statusTexts[$statusCode] ?? 'Error'),
            'detail' => $detail,
        ], $statusCode));
    }
}
