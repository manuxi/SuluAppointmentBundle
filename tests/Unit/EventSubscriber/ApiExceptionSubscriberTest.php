<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\EventSubscriber;

use Manuxi\SuluAppointmentBundle\EventSubscriber\ApiExceptionSubscriber;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Sulu\Component\Rest\Exception\TranslationErrorMessageExceptionInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @covers \Manuxi\SuluAppointmentBundle\EventSubscriber\ApiExceptionSubscriber
 */
class ApiExceptionSubscriberTest extends TestCase
{
    private TranslatorInterface&MockObject $translator;
    private ApiExceptionSubscriber $subscriber;
    private HttpKernelInterface&MockObject $kernel;

    protected function setUp(): void
    {
        $this->translator = $this->createMock(TranslatorInterface::class);
        $this->subscriber = new ApiExceptionSubscriber($this->translator);
        $this->kernel = $this->createMock(HttpKernelInterface::class);
    }

    public function testGetSubscribedEvents(): void
    {
        $events = ApiExceptionSubscriber::getSubscribedEvents();

        $this->assertArrayHasKey(KernelEvents::EXCEPTION, $events);
        $this->assertSame(['onKernelException', 256], $events[KernelEvents::EXCEPTION]);
    }

    public function testIgnoresNonAdminApiRequests(): void
    {
        $request = Request::create('/api/something');
        $exception = new \RuntimeException('Test error');
        $event = new ExceptionEvent($this->kernel, $request, HttpKernelInterface::MAIN_REQUEST, $exception);

        $this->subscriber->onKernelException($event);

        $this->assertNull($event->getResponse());
    }

    public function testIgnoresFrontendRequests(): void
    {
        $request = Request::create('/page/contact');
        $exception = new \RuntimeException('Test');
        $event = new ExceptionEvent($this->kernel, $request, HttpKernelInterface::MAIN_REQUEST, $exception);

        $this->subscriber->onKernelException($event);

        $this->assertNull($event->getResponse());
    }

    public function testHandlesHttpExceptionWithCorrectStatusCode(): void
    {
        $request = Request::create('/admin/api/appointments');

        $httpException = new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Not Found');

        $event = new ExceptionEvent($this->kernel, $request, HttpKernelInterface::MAIN_REQUEST, $httpException);

        $this->subscriber->onKernelException($event);

        $response = $event->getResponse();
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(404, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertSame(404, $data['code']);
        $this->assertSame('Not Found', $data['message']);
        $this->assertNull($data['detail']);
    }

    public function testHandlesGenericExceptionWith500(): void
    {
        $request = Request::create('/admin/api/appointments');
        $exception = new \RuntimeException('Something broke');
        $event = new ExceptionEvent($this->kernel, $request, HttpKernelInterface::MAIN_REQUEST, $exception);

        $this->subscriber->onKernelException($event);

        $response = $event->getResponse();
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(500, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertSame(500, $data['code']);
        $this->assertSame('Something broke', $data['message']);
        $this->assertNull($data['detail']);
    }

    public function testHandlesTranslationErrorMessageException(): void
    {
        $request = Request::create('/admin/api/appointments');

        // Create an exception that is both HttpExceptionInterface and TranslationErrorMessageExceptionInterface
        $exception = new class (409, 'Collision') extends \Symfony\Component\HttpKernel\Exception\HttpException implements TranslationErrorMessageExceptionInterface {
            public function getMessageTranslationKey(): string
            {
                return 'sulu_appointment.errors.collision';
            }

            public function getMessageTranslationParameters(): array
            {
                return [];
            }
        };

        $this->translator->expects($this->once())
            ->method('trans')
            ->with('sulu_appointment.errors.collision', [], 'admin')
            ->willReturn('A collision was detected');

        $event = new ExceptionEvent($this->kernel, $request, HttpKernelInterface::MAIN_REQUEST, $exception);

        $this->subscriber->onKernelException($event);

        $response = $event->getResponse();
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(409, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertSame(409, $data['code']);
        $this->assertSame('Collision', $data['message']);
        $this->assertSame('A collision was detected', $data['detail']);
    }

    public function testResponseFormatContainsAllKeys(): void
    {
        $request = Request::create('/admin/api/resources');
        $exception = new \RuntimeException('Test');
        $event = new ExceptionEvent($this->kernel, $request, HttpKernelInterface::MAIN_REQUEST, $exception);

        $this->subscriber->onKernelException($event);

        $data = json_decode($event->getResponse()->getContent(), true);
        $this->assertArrayHasKey('code', $data);
        $this->assertArrayHasKey('message', $data);
        $this->assertArrayHasKey('detail', $data);
    }

    public function testExceptionWithEmptyMessageUsesStatusText(): void
    {
        $request = Request::create('/admin/api/appointments');
        $exception = new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('');
        $event = new ExceptionEvent($this->kernel, $request, HttpKernelInterface::MAIN_REQUEST, $exception);

        $this->subscriber->onKernelException($event);

        $data = json_decode($event->getResponse()->getContent(), true);
        // When message is empty, the fallback is Response::$statusTexts[$statusCode] ?? 'Error'
        $this->assertSame('Not Found', $data['message']);
    }
}
