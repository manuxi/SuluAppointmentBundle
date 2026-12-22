<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\EventSubscriber;

use Manuxi\SuluAppointmentBundle\EventSubscriber\ApiExceptionSubscriber;
use Manuxi\SuluAppointmentBundle\Exception\AppointmentCollisionException;
use Manuxi\SuluAppointmentBundle\Exception\StartAfterEndException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\EventListener\ErrorListener;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolver;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\Firewall\ExceptionListener;
use Symfony\Component\Security\Http\HttpUtils;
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
        $this->translator->method('trans')->willReturnCallback(
            static fn (string $key): string => 'translated:' . $key
        );
        $this->subscriber = new ApiExceptionSubscriber($this->translator);
        $this->kernel = $this->createMock(HttpKernelInterface::class);
    }

    public function testPriorityRunsAfterSecurityAndLoggerButBeforeErrorController(): void
    {
        $events = ApiExceptionSubscriber::getSubscribedEvents();

        $this->assertArrayHasKey(KernelEvents::EXCEPTION, $events);
        [$method, $priority] = $events[KernelEvents::EXCEPTION];
        $this->assertSame('onKernelException', $method);
        // Security ExceptionListener: 1, ErrorListener::logKernelException: 0, ErrorListener::onKernelException: -128
        $this->assertLessThan(0, $priority);
        $this->assertGreaterThan(-128, $priority);
    }

    public function testHandlesCollisionExceptionWith409AndTranslatedDetail(): void
    {
        $event = $this->createEvent('/admin/api/appointments', new AppointmentCollisionException('Collision'));

        $this->subscriber->onKernelException($event);

        $response = $event->getResponse();
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(409, $response->getStatusCode());

        $data = json_decode((string) $response->getContent(), true);
        $this->assertSame(409, $data['code']);
        $this->assertSame('Collision', $data['message']);
        $this->assertSame('translated:sulu_appointment.errors.collision', $data['detail']);
    }

    public function testHandlesStartAfterEndExceptionWith400(): void
    {
        $event = $this->createEvent('/admin/api/appointments/abc', new StartAfterEndException('End date must be after start date.'));

        $this->subscriber->onKernelException($event);

        $response = $event->getResponse();
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(400, $response->getStatusCode());

        $data = json_decode((string) $response->getContent(), true);
        $this->assertSame(400, $data['code']);
        $this->assertSame('translated:sulu_appointment.errors.start_after_end', $data['detail']);
    }

    public function testOwnExceptionWithEmptyMessageUsesStatusText(): void
    {
        $event = $this->createEvent('/admin/api/appointments', new AppointmentCollisionException());

        $this->subscriber->onKernelException($event);

        $data = json_decode((string) $event->getResponse()?->getContent(), true);
        $this->assertSame('Conflict', $data['message']);
    }

    public function testIgnoresOwnExceptionOutsideAdminApi(): void
    {
        $event = $this->createEvent('/api/something', new AppointmentCollisionException('Collision'));

        $this->subscriber->onKernelException($event);

        $this->assertNull($event->getResponse());
        $this->assertFalse($event->isPropagationStopped());
    }

    public function testIgnoresForeignRuntimeExceptionAndDoesNotLeakItsMessage(): void
    {
        $exception = new \RuntimeException('SQLSTATE[42S02]: Base table or view not found: Table x.secret');
        $event = $this->createEvent('/admin/api/contacts', $exception);

        $this->subscriber->onKernelException($event);

        $this->assertNull($event->getResponse());
        $this->assertFalse($event->isPropagationStopped());
        $this->assertSame($exception, $event->getThrowable());
    }

    public function testIgnoresForeignHttpException(): void
    {
        $event = $this->createEvent('/admin/api/pages', new NotFoundHttpException('Not Found'));

        $this->subscriber->onKernelException($event);

        $this->assertNull($event->getResponse());
        $this->assertFalse($event->isPropagationStopped());
    }

    public function testIgnoresAccessDeniedException(): void
    {
        $event = $this->createEvent('/admin/api/appointments', new AccessDeniedException());

        $this->subscriber->onKernelException($event);

        $this->assertNull($event->getResponse());
        $this->assertFalse($event->isPropagationStopped());
    }

    public function testAccessDeniedUnderAdminApiEndsAs403WithSymfonyListeners(): void
    {
        [$dispatcher, $logger] = $this->createKernelExceptionPipeline();
        $event = $this->createEvent('/admin/api/appointments', new AccessDeniedException('Access Denied.'));

        $dispatcher->dispatch($event, KernelEvents::EXCEPTION);

        $this->assertNotInstanceOf(JsonResponse::class, $event->getResponse());
        $this->assertSame(403, $event->getResponse()?->getStatusCode());
        $this->assertNotEmpty($logger->records, 'The error logger must still run.');
    }

    public function testAuthenticationExceptionUnderAdminApiEndsAs401WithSymfonyListeners(): void
    {
        [$dispatcher] = $this->createKernelExceptionPipeline();
        $event = $this->createEvent('/admin/api/appointments', new AuthenticationException('Session expired.'));

        $dispatcher->dispatch($event, KernelEvents::EXCEPTION);

        $this->assertNotInstanceOf(JsonResponse::class, $event->getResponse());
        $this->assertSame(401, $event->getResponse()?->getStatusCode());
    }

    public function testForeignExceptionIsLoggedAndRenderedBySymfonyErrorHandling(): void
    {
        [$dispatcher, $logger] = $this->createKernelExceptionPipeline();
        $event = $this->createEvent('/admin/api/contacts', new \RuntimeException('SQLSTATE secret'));

        $dispatcher->dispatch($event, KernelEvents::EXCEPTION);

        $response = $event->getResponse();
        $this->assertNotInstanceOf(JsonResponse::class, $response);
        $this->assertSame(500, $response?->getStatusCode());
        $this->assertSame('error-controller', $response?->getContent());
        $this->assertCount(1, $logger->records);
        $this->assertSame('critical', $logger->records[0]);
    }

    public function testOwnExceptionIsStillLoggedWithSymfonyListeners(): void
    {
        [$dispatcher, $logger] = $this->createKernelExceptionPipeline();
        $event = $this->createEvent('/admin/api/appointments', new AppointmentCollisionException('Collision'));

        $dispatcher->dispatch($event, KernelEvents::EXCEPTION);

        $this->assertInstanceOf(JsonResponse::class, $event->getResponse());
        $this->assertSame(409, $event->getResponse()->getStatusCode());
        $this->assertCount(1, $logger->records);
    }

    private function createEvent(string $path, \Throwable $exception): ExceptionEvent
    {
        return new ExceptionEvent($this->kernel, Request::create($path), HttpKernelInterface::MAIN_REQUEST, $exception);
    }

    /**
     * Dispatcher with the real Symfony listeners that run on kernel.exception in an admin request:
     * the firewall's ExceptionListener (priority 1), the ErrorListener (log 0, render -128) and this subscriber.
     *
     * @return array{0: EventDispatcher, 1: object{records: list<string>}}
     */
    private function createKernelExceptionPipeline(): array
    {
        $logger = new class () extends AbstractLogger {
            /** @var list<string> */
            public array $records = [];

            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $this->records[] = (string) $level;
            }
        };

        $tokenStorage = new TokenStorage();
        $user = new InMemoryUser('admin', null, ['ROLE_USER']);
        $tokenStorage->setToken(new UsernamePasswordToken($user, 'admin', ['ROLE_USER']));

        $dispatcher = new EventDispatcher();
        (new ExceptionListener($tokenStorage, new AuthenticationTrustResolver(), new HttpUtils(), 'admin'))
            ->register($dispatcher);
        $dispatcher->addSubscriber(new ErrorListener('error_controller', $logger));
        $dispatcher->addSubscriber($this->subscriber);

        // Stands in for Sulu's error controller: renders the status code of the (possibly replaced) exception.
        $this->kernel->method('handle')->willReturnCallback(
            static function (Request $request): Response {
                $exception = $request->attributes->get('exception');
                $status = $exception instanceof \Throwable
                    ? FlattenException::createFromThrowable($exception)->getStatusCode()
                    : 500;

                return new Response('error-controller', $status);
            }
        );

        return [$dispatcher, $logger];
    }
}
