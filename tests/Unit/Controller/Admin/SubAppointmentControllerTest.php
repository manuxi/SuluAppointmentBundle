<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Manuxi\SuluAppointmentBundle\Controller\Admin\SubAppointmentController;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use Manuxi\SuluAppointmentBundle\Repository\SubAppointmentRepository;
use Manuxi\SuluAppointmentBundle\Service\SubAppointmentStatusSelect;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Controller\Admin\SubAppointmentController
 */
class SubAppointmentControllerTest extends TestCase
{
    private SubAppointmentRepository&MockObject $subAppointmentRepository;
    private EntityManagerInterface&MockObject $em;
    private SubAppointmentController $controller;

    protected function setUp(): void
    {
        $this->subAppointmentRepository = $this->createMock(SubAppointmentRepository::class);
        $this->em = $this->createMock(EntityManagerInterface::class);

        $this->controller = new SubAppointmentController(
            $this->createMock(AppointmentRepository::class),
            $this->subAppointmentRepository,
            $this->createMock(SecurityCheckerInterface::class),
            $this->em,
            $this->createMock(SubAppointmentStatusSelect::class),
            $this->createMock(TranslatorInterface::class),
            $this->createMock(MediaManagerInterface::class),
        );
    }

    public function testCreateRejectsInvalidJson(): void
    {
        $this->em->expects($this->never())->method('persist');

        $this->expectException(BadRequestHttpException::class);
        $this->controller->createAction(new Request([], [], [], [], [], [], '{"appointmentId":'));
    }

    public function testCreateRejectsInvalidStart(): void
    {
        $this->em->expects($this->never())->method('persist');

        $this->expectException(BadRequestHttpException::class);
        $this->controller->createAction($this->jsonRequest(['appointmentId' => 'uuid-1', 'start' => 'tomorrow-ish']));
    }

    public function testUpdateRejectsEmptyBody(): void
    {
        $this->subAppointmentRepository->method('find')->willReturn(new SubAppointment(new Appointment(), new Resource()));
        $this->em->expects($this->never())->method('flush');

        $this->expectException(BadRequestHttpException::class);
        $this->controller->updateAction(1, new Request([], [], [], [], [], [], ''));
    }

    public function testUpdateRejectsInvalidEnd(): void
    {
        $this->subAppointmentRepository->method('find')->willReturn(new SubAppointment(new Appointment(), new Resource()));
        $this->em->expects($this->never())->method('flush');

        $this->expectException(BadRequestHttpException::class);
        $this->controller->updateAction(1, $this->jsonRequest(['end' => 'later']));
    }

    /**
     * @param array<string, mixed> $body
     */
    private function jsonRequest(array $body): Request
    {
        return new Request([], [], [], [], [], [], json_encode($body, \JSON_THROW_ON_ERROR));
    }
}
