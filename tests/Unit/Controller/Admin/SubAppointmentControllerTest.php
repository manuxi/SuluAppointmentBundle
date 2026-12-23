<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Manuxi\SuluAppointmentBundle\Controller\Admin\SubAppointmentController;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Entity\ResourceDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use Manuxi\SuluAppointmentBundle\Exception\AppointmentCollisionException;
use Manuxi\SuluAppointmentBundle\Exception\SubAppointmentCollisionException;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use Manuxi\SuluAppointmentBundle\Repository\SubAppointmentRepository;
use Manuxi\SuluAppointmentBundle\Service\SubAppointmentStatusSelect;
use PHPUnit\Framework\Attributes\DataProvider;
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

    private AppointmentRepository&MockObject $appointmentRepository;
    private EntityRepository&MockObject $resourceRepository;

    protected function setUp(): void
    {
        $this->subAppointmentRepository = $this->createMock(SubAppointmentRepository::class);
        $this->appointmentRepository = $this->createMock(AppointmentRepository::class);
        $this->resourceRepository = $this->createMock(EntityRepository::class);
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->em->method('getRepository')->with(Resource::class)->willReturn($this->resourceRepository);

        $this->controller = new SubAppointmentController(
            $this->appointmentRepository,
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

    public function testCreateIntoAnOccupiedSlotIsAConflict(): void
    {
        $room = $this->room();
        $appointment = new Appointment();
        $other = $this->sub(new Appointment(), $room, 7, SubAppointment::STATUS_SCHEDULED);
        $this->appointmentRepository->method('findOneByUuid')->willReturn($appointment);
        $this->resourceRepository->method('find')->willReturn($room);
        $this->subAppointmentRepository->expects($this->once())
            ->method('findGlobalCollision')
            ->with($room->getId(), $this->anything(), $this->anything(), null)
            ->willReturn($other);
        $this->em->expects($this->never())->method('persist');

        try {
            $this->controller->createAction($this->jsonRequest([
                'appointmentId' => 'uuid-1',
                'resource' => $room->getId(),
                'start' => '2026-12-23 10:00',
                'end' => '2026-12-23 10:30',
            ]));
            $this->fail('Expected a sub-appointment collision.');
        } catch (SubAppointmentCollisionException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
            $this->assertSame(SubAppointmentCollisionException::KEY_SLOT, $exception->getMessageTranslationKey());
            $this->assertSame('Room 1, 2026-12-23 10:00–10:30', $exception->getMessageTranslationParameters()['{sub}']);
        }

        $this->assertCount(0, $appointment->getSubAppointments());
    }

    public function testCreateCancelledSubAppointmentDoesNotOccupyTheSlot(): void
    {
        $room = $this->room();
        $this->appointmentRepository->method('findOneByUuid')->willReturn(new Appointment());
        $this->resourceRepository->method('find')->willReturn($room);
        $this->subAppointmentRepository->expects($this->never())->method('findGlobalCollision');
        $this->em->expects($this->once())->method('flush');

        $this->controller->createAction($this->jsonRequest([
            'appointmentId' => 'uuid-1',
            'resource' => $room->getId(),
            'start' => '2026-12-23 10:00',
            'end' => '2026-12-23 10:30',
            'status' => 'cancelled',
        ]));
    }

    public function testMovingIntoAnOccupiedSlotIsAConflict(): void
    {
        $room = $this->room();
        $sub = $this->sub(new Appointment(), $room, 3, SubAppointment::STATUS_SCHEDULED);
        $other = $this->sub(new Appointment(), $room, 7, SubAppointment::STATUS_SCHEDULED);
        $this->subAppointmentRepository->method('find')->willReturn($sub);
        $this->subAppointmentRepository->expects($this->once())
            ->method('findGlobalCollision')
            ->with($room->getId(), $this->anything(), $this->anything(), 3)
            ->willReturn($other);
        $this->em->expects($this->never())->method('flush');

        $this->expectException(SubAppointmentCollisionException::class);
        $this->expectExceptionMessage('Sub-appointment #3 Room 1, 2026-12-23 11:00–11:30 collides with sub-appointment #7');

        $this->controller->updateAction(3, $this->jsonRequest(['start' => '2026-12-23 11:00', 'end' => '2026-12-23 11:30']));
    }

    public function testEditingACancelledSubAppointmentIsNotChecked(): void
    {
        $sub = $this->sub(new Appointment(), $this->room(), 3, SubAppointment::STATUS_CANCELLED);
        $this->subAppointmentRepository->method('find')->willReturn($sub);
        $this->subAppointmentRepository->expects($this->never())->method('findGlobalCollision');
        $this->em->expects($this->once())->method('flush');

        $this->controller->updateAction(3, $this->jsonRequest(['notes' => 'moved', 'start' => '2026-12-23 11:00']));
    }

    public function testReactivatingByUpdateIsAConflictWhenTheSlotIsTaken(): void
    {
        $room = $this->room();
        $sub = $this->sub(new Appointment(), $room, 3, SubAppointment::STATUS_CANCELLED);
        $this->subAppointmentRepository->method('find')->willReturn($sub);
        $this->subAppointmentRepository->method('findGlobalCollision')
            ->willReturn($this->sub(new Appointment(), $room, 7, SubAppointment::STATUS_SCHEDULED));

        try {
            $this->controller->updateAction(3, $this->jsonRequest(['status' => 'scheduled']));
            $this->fail('Expected a sub-appointment collision.');
        } catch (SubAppointmentCollisionException $exception) {
            $this->assertSame(SubAppointmentCollisionException::KEY_REACTIVATE, $exception->getMessageTranslationKey());
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function occupyingStatuses(): iterable
    {
        foreach (SubAppointment::VALID_STATUSES as $status) {
            if ($status !== SubAppointment::STATUS_CANCELLED) {
                yield $status => [$status];
            }
        }
    }

    #[DataProvider('occupyingStatuses')]
    public function testChangingStatusFromCancelledIsAConflictWhenTheSlotIsTaken(string $status): void
    {
        $room = $this->room();
        $sub = $this->sub(new Appointment(), $room, 3, SubAppointment::STATUS_CANCELLED);
        $this->subAppointmentRepository->method('find')->willReturn($sub);
        $this->subAppointmentRepository->expects($this->once())
            ->method('findGlobalCollision')
            ->with($room->getId(), $sub->getStart(), $sub->getEnd(), 3)
            ->willReturn($this->sub(new Appointment(), $room, 7, SubAppointment::STATUS_SCHEDULED));
        $this->em->expects($this->never())->method('flush');

        try {
            $this->controller->changeStatusAction(3, $this->jsonRequest(['status' => $status]));
            $this->fail('Expected a sub-appointment collision.');
        } catch (SubAppointmentCollisionException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
            $this->assertSame(SubAppointmentCollisionException::KEY_REACTIVATE, $exception->getMessageTranslationKey());
        }
    }

    public function testChangingStatusFromCancelledIsAllowedWhenTheSlotIsFree(): void
    {
        $sub = $this->sub(new Appointment(), $this->room(), 3, SubAppointment::STATUS_CANCELLED);
        $this->subAppointmentRepository->method('find')->willReturn($sub);
        $this->subAppointmentRepository->expects($this->once())->method('findGlobalCollision')->willReturn(null);
        $this->em->expects($this->once())->method('flush');

        $this->controller->changeStatusAction(3, $this->jsonRequest(['status' => 'scheduled']));

        $this->assertSame(SubAppointment::STATUS_SCHEDULED, $sub->getStatus());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function statusChangesWithoutCheck(): iterable
    {
        yield 'occupying to occupying' => [SubAppointment::STATUS_SCHEDULED, SubAppointment::STATUS_WAITING];
        yield 'occupying to cancelled' => [SubAppointment::STATUS_SCHEDULED, SubAppointment::STATUS_CANCELLED];
        yield 'cancelled stays cancelled' => [SubAppointment::STATUS_CANCELLED, SubAppointment::STATUS_CANCELLED];
    }

    #[DataProvider('statusChangesWithoutCheck')]
    public function testOtherStatusChangesAreNotChecked(string $from, string $to): void
    {
        $sub = $this->sub(new Appointment(), $this->room(), 3, $from);
        $this->subAppointmentRepository->method('find')->willReturn($sub);
        $this->subAppointmentRepository->expects($this->never())->method('findGlobalCollision');
        $this->em->expects($this->once())->method('flush');

        $this->controller->changeStatusAction(3, $this->jsonRequest(['status' => $to]));
    }

    /**
     * The recalculation in postFlush would bring the cancelled appointment
     * back without any check, so its own slot is checked first.
     */
    public function testReactivatingASubAppointmentOfACancelledAppointmentChecksTheAppointmentSlot(): void
    {
        $room = $this->room();
        $appointment = $this->cancelledAppointment($room);
        $sub = $this->sub($appointment, $room, 3, SubAppointment::STATUS_CANCELLED);
        $this->subAppointmentRepository->method('find')->willReturn($sub);
        $this->appointmentRepository->expects($this->once())
            ->method('hasCollision')
            ->with(
                $room->getId(),
                new \DateTime('2026-12-23 09:00'),
                new \DateTime('2026-12-23 12:00'),
                $appointment->getId()
            )
            ->willReturn(true);
        $this->subAppointmentRepository->expects($this->never())->method('findGlobalCollision');
        $this->em->expects($this->never())->method('flush');

        try {
            $this->controller->changeStatusAction(3, $this->jsonRequest(['status' => SubAppointment::STATUS_SCHEDULED]));
            $this->fail('Expected an appointment collision.');
        } catch (AppointmentCollisionException $exception) {
            $this->assertSame(AppointmentCollisionException::class, $exception::class);
            $this->assertSame(409, $exception->getStatusCode());
            $this->assertSame('sulu_appointment.errors.collision', $exception->getMessageTranslationKey());
        }

        $this->assertSame(SubAppointment::STATUS_CANCELLED, $sub->getStatus());
    }

    public function testReactivatingASubAppointmentOfACancelledAppointmentIsAllowedWhenItsSlotIsFree(): void
    {
        $room = $this->room();
        $sub = $this->sub($this->cancelledAppointment($room), $room, 3, SubAppointment::STATUS_CANCELLED);
        $this->subAppointmentRepository->method('find')->willReturn($sub);
        $this->appointmentRepository->expects($this->once())->method('hasCollision')->willReturn(false);
        $this->subAppointmentRepository->expects($this->once())->method('findGlobalCollision')->willReturn(null);
        $this->em->expects($this->once())->method('flush');

        $this->controller->changeStatusAction(3, $this->jsonRequest(['status' => SubAppointment::STATUS_WAITING]));

        $this->assertSame(SubAppointment::STATUS_WAITING, $sub->getStatus());
    }

    public function testReactivatingByUpdateChecksTheSlotOfACancelledAppointment(): void
    {
        $room = $this->room();
        $appointment = $this->cancelledAppointment($room);
        $sub = $this->sub($appointment, $room, 3, SubAppointment::STATUS_CANCELLED);
        $this->subAppointmentRepository->method('find')->willReturn($sub);
        $this->appointmentRepository->expects($this->once())
            ->method('hasCollision')
            ->with($room->getId(), $this->anything(), $this->anything(), $appointment->getId())
            ->willReturn(true);
        $this->subAppointmentRepository->expects($this->never())->method('findGlobalCollision');
        $this->em->expects($this->never())->method('flush');

        try {
            $this->controller->updateAction(3, $this->jsonRequest([
                'status' => 'scheduled:Scheduled',
                'start' => '2026-12-23T11:00:00',
                'notes' => 'changed',
            ]));
            $this->fail('Expected an appointment collision.');
        } catch (AppointmentCollisionException $exception) {
            $this->assertSame(AppointmentCollisionException::class, $exception::class);
            $this->assertSame(409, $exception->getStatusCode());
        }

        // Checked before the sub-appointment is touched.
        $this->assertSame(SubAppointment::STATUS_CANCELLED, $sub->getStatus());
        $this->assertNull($sub->getNotes());
        $this->assertEquals(new \DateTime('2026-12-23 10:00'), $sub->getStart());
    }

    public function testUpdateOfACancelledAppointmentIsAllowedWhenItsSlotIsFree(): void
    {
        $room = $this->room();
        $sub = $this->sub($this->cancelledAppointment($room), $room, 3, SubAppointment::STATUS_CANCELLED);
        $this->subAppointmentRepository->method('find')->willReturn($sub);
        $this->appointmentRepository->expects($this->once())->method('hasCollision')->willReturn(false);
        $this->subAppointmentRepository->method('findGlobalCollision')->willReturn(null);
        $this->em->expects($this->once())->method('flush');

        $this->controller->updateAction(3, $this->jsonRequest(['status' => 'waiting']));

        $this->assertSame(SubAppointment::STATUS_WAITING, $sub->getStatus());
    }

    /**
     * Old data: an active sub-appointment under a cancelled appointment. Any
     * status change by PUT that keeps it active brings the appointment back.
     */
    public function testUpdateOfAnActiveSubAppointmentUnderACancelledAppointmentChecksTheAppointmentSlot(): void
    {
        $room = $this->room();
        $appointment = $this->cancelledAppointment($room);
        $sub = $this->sub($appointment, $room, 3, SubAppointment::STATUS_SCHEDULED);
        $this->subAppointmentRepository->method('find')->willReturn($sub);
        $this->appointmentRepository->expects($this->once())
            ->method('hasCollision')
            ->with($room->getId(), $this->anything(), $this->anything(), $appointment->getId())
            ->willReturn(true);
        $this->em->expects($this->never())->method('flush');

        $this->expectException(AppointmentCollisionException::class);

        $this->controller->updateAction(3, $this->jsonRequest(['status' => 'waiting']));
    }

    public function testCreatingAnActiveSubAppointmentUnderACancelledAppointmentChecksTheAppointmentSlot(): void
    {
        $room = $this->room();
        $appointment = $this->cancelledAppointment($room);
        $this->appointmentRepository->method('findOneByUuid')->willReturn($appointment);
        $this->resourceRepository->method('find')->willReturn($room);
        $this->appointmentRepository->expects($this->once())
            ->method('hasCollision')
            ->with($room->getId(), new \DateTime('2026-12-23 09:00'), new \DateTime('2026-12-23 12:00'), $appointment->getId())
            ->willReturn(true);
        $this->subAppointmentRepository->expects($this->never())->method('findGlobalCollision');
        $this->em->expects($this->never())->method('persist');

        try {
            $this->controller->createAction($this->jsonRequest([
                'appointmentId' => $appointment->getId(),
                'resource' => $room->getId(),
                'start' => '2026-12-23 10:00',
                'end' => '2026-12-23 10:30',
            ]));
            $this->fail('Expected an appointment collision.');
        } catch (AppointmentCollisionException $exception) {
            $this->assertSame(AppointmentCollisionException::class, $exception::class);
            $this->assertSame(409, $exception->getStatusCode());
        }

        $this->assertCount(0, $appointment->getSubAppointments());
    }

    public function testCreatingUnderACancelledAppointmentIsAllowedWhenItsSlotIsFree(): void
    {
        $room = $this->room();
        $appointment = $this->cancelledAppointment($room);
        $this->appointmentRepository->method('findOneByUuid')->willReturn($appointment);
        $this->resourceRepository->method('find')->willReturn($room);
        $this->appointmentRepository->expects($this->once())->method('hasCollision')->willReturn(false);
        $this->subAppointmentRepository->method('findGlobalCollision')->willReturn(null);
        $this->em->expects($this->once())->method('persist');

        $response = $this->controller->createAction($this->jsonRequest([
            'appointmentId' => $appointment->getId(),
            'resource' => $room->getId(),
            'start' => '2026-12-23 10:00',
            'end' => '2026-12-23 10:30',
        ]));

        $this->assertSame(201, $response->getStatusCode());
    }

    public function testCreatingACancelledSubAppointmentUnderACancelledAppointmentDoesNotCheckTheAppointment(): void
    {
        $room = $this->room();
        $appointment = $this->cancelledAppointment($room);
        $this->appointmentRepository->method('findOneByUuid')->willReturn($appointment);
        $this->resourceRepository->method('find')->willReturn($room);
        $this->appointmentRepository->expects($this->never())->method('hasCollision');
        $this->em->expects($this->once())->method('persist');

        $this->controller->createAction($this->jsonRequest([
            'appointmentId' => $appointment->getId(),
            'resource' => $room->getId(),
            'start' => '2026-12-23 10:00',
            'status' => 'cancelled',
        ]));
    }

    public function testUpdateKeepingTheSubAppointmentCancelledDoesNotCheckTheAppointment(): void
    {
        $room = $this->room();
        $sub = $this->sub($this->cancelledAppointment($room), $room, 3, SubAppointment::STATUS_CANCELLED);
        $this->subAppointmentRepository->method('find')->willReturn($sub);
        $this->appointmentRepository->expects($this->never())->method('hasCollision');
        $this->em->expects($this->once())->method('flush');

        $this->controller->updateAction(3, $this->jsonRequest(['status' => 'cancelled', 'notes' => 'still off']));
    }

    public function testTheAppointmentSlotIsNotCheckedWhenTheAppointmentStaysAsItIs(): void
    {
        $room = $this->room();
        $cancelled = $this->cancelledAppointment($room);
        $staysCancelled = $this->sub($cancelled, $room, 3, SubAppointment::STATUS_CANCELLED);

        $scheduled = $this->cancelledAppointment($room);
        $scheduled->getDimensionContents()->first()->setStatus('scheduled');
        $ofScheduled = $this->sub($scheduled, $room, 4, SubAppointment::STATUS_CANCELLED);

        $this->subAppointmentRepository->method('find')->willReturnOnConsecutiveCalls($staysCancelled, $ofScheduled);
        $this->subAppointmentRepository->method('findGlobalCollision')->willReturn(null);
        $this->appointmentRepository->expects($this->never())->method('hasCollision');

        $this->controller->changeStatusAction(3, $this->jsonRequest(['status' => SubAppointment::STATUS_CANCELLED]));
        $this->controller->changeStatusAction(4, $this->jsonRequest(['status' => SubAppointment::STATUS_SCHEDULED]));
    }

    private function cancelledAppointment(Resource $room): Appointment
    {
        $appointment = new Appointment();
        $content = new AppointmentDimensionContent($appointment);
        $content->setLocale('de');
        $content->setStage('draft');
        $content->setStatus('cancelled');
        $content->setAppointmentResource($room);
        $content->setStart(new \DateTime('2026-12-23 09:00'));
        $content->setEnd(new \DateTime('2026-12-23 12:00'));
        $appointment->addDimensionContent($content);

        return $appointment;
    }

    private function room(): Resource
    {
        $room = new Resource();
        $content = new ResourceDimensionContent($room);
        $content->setLocale('de');
        $content->setStage('draft');
        $content->setTitle('Room 1');
        $room->addDimensionContent($content);

        return $room;
    }

    private function sub(Appointment $appointment, Resource $resource, int $id, string $status): SubAppointment
    {
        $sub = new SubAppointment($appointment, $resource);
        (new \ReflectionProperty(SubAppointment::class, 'id'))->setValue($sub, $id);
        $sub->setStart(new \DateTime('2026-12-23 10:00'));
        $sub->setEnd(new \DateTime('2026-12-23 10:30'));
        $sub->setStatus($status);
        $appointment->addSubAppointment($sub);

        return $sub;
    }

    /**
     * @param array<string, mixed> $body
     */
    private function jsonRequest(array $body): Request
    {
        return new Request([], [], [], [], [], [], json_encode($body, \JSON_THROW_ON_ERROR));
    }
}
