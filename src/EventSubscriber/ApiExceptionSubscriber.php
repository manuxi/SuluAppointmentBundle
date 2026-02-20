<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Contracts\Translation\TranslatorInterface;
use Sulu\Component\Rest\Exception\TranslationErrorMessageExceptionInterface;

class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => ['onKernelException', 256],
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();

        if (!str_starts_with($request->getPathInfo(), '/admin/api/')) {
            return;
        }

        $exception = $event->getThrowable();
        $statusCode = $exception instanceof HttpExceptionInterface
            ? $exception->getStatusCode()
            : 500;

        $detail = null;
        if ($exception instanceof TranslationErrorMessageExceptionInterface) {
            $detail = $this->translator->trans(
                $exception->getMessageTranslationKey(),
                $exception->getMessageTranslationParameters(),
                'admin'
            );
        }

        $event->setResponse(new JsonResponse([
            'code' => $statusCode,
            'message' => $exception->getMessage() ?: Response::$statusTexts[$statusCode] ?? 'Error',
            'detail' => $detail,
        ], $statusCode));
    }
}