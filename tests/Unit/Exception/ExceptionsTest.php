<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Exception;

use Manuxi\SuluAppointmentBundle\Exception\AppointmentCollisionException;
use Manuxi\SuluAppointmentBundle\Exception\StartAfterEndException;
use PHPUnit\Framework\TestCase;
use Sulu\Component\Rest\Exception\TranslationErrorMessageExceptionInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Exception\StartAfterEndException
 * @covers \Manuxi\SuluAppointmentBundle\Exception\AppointmentCollisionException
 */
class ExceptionsTest extends TestCase
{
    public function testStartAfterEndExceptionExtendsInvalidArgument(): void
    {
        $exception = new StartAfterEndException();
        $this->assertInstanceOf(\InvalidArgumentException::class, $exception);
    }

    public function testStartAfterEndExceptionImplementsTranslationInterface(): void
    {
        $exception = new StartAfterEndException();
        $this->assertInstanceOf(TranslationErrorMessageExceptionInterface::class, $exception);
    }

    public function testStartAfterEndExceptionTranslationKey(): void
    {
        $exception = new StartAfterEndException();
        $this->assertSame('sulu_appointment.errors.start_after_end', $exception->getMessageTranslationKey());
    }

    public function testStartAfterEndExceptionTranslationParameters(): void
    {
        $exception = new StartAfterEndException();
        $this->assertSame([], $exception->getMessageTranslationParameters());
    }

    public function testStartAfterEndExceptionWithCustomMessage(): void
    {
        $exception = new StartAfterEndException('Custom message');
        $this->assertSame('Custom message', $exception->getMessage());
    }

    public function testAppointmentCollisionExceptionExtendsConflictHttp(): void
    {
        $exception = new AppointmentCollisionException();
        $this->assertInstanceOf(ConflictHttpException::class, $exception);
    }

    public function testAppointmentCollisionExceptionImplementsTranslationInterface(): void
    {
        $exception = new AppointmentCollisionException();
        $this->assertInstanceOf(TranslationErrorMessageExceptionInterface::class, $exception);
    }

    public function testAppointmentCollisionExceptionTranslationKey(): void
    {
        $exception = new AppointmentCollisionException();
        $this->assertSame('sulu_appointment.errors.collision', $exception->getMessageTranslationKey());
    }

    public function testAppointmentCollisionExceptionTranslationParameters(): void
    {
        $exception = new AppointmentCollisionException();
        $this->assertSame([], $exception->getMessageTranslationParameters());
    }

    public function testAppointmentCollisionExceptionStatusCode(): void
    {
        $exception = new AppointmentCollisionException();
        $this->assertSame(409, $exception->getStatusCode());
    }
}
