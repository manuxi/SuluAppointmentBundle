<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Manuxi\SuluAdminExtrasBundle\Service\ColorPaletteProvider;
use Manuxi\SuluAppointmentBundle\Controller\Admin\AppointmentController;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Exception\AppointmentCollisionException;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use Manuxi\SuluAppointmentBundle\Service\AppointmentStatusSelect;
use Manuxi\SuluAppointmentBundle\Service\AvailableTimeService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\ActivityBundle\Application\Collector\DomainEventCollectorInterface;
use Sulu\Bundle\CategoryBundle\Entity\CategoryRepositoryInterface;
use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Sulu\Bundle\TagBundle\Tag\TagManagerInterface;
use Sulu\Bundle\TrashBundle\Application\TrashManager\TrashManagerInterface;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Controller\Admin\AppointmentController
 * @covers \Manuxi\SuluAppointmentBundle\Controller\Admin\JsonRequestTrait
 */
class AppointmentControllerTest extends TestCase
{
    private const CONTEXT = 'sulu.appointments.appointments';

    private AppointmentRepository&MockObject $repository;
    private EntityManagerInterface&MockObject $em;

    /** @var list<string> permissions that are denied, e.g. "live" */
    private array $deniedPermissions = [];

    /** @var list<string> permissions that were checked, as "context:permission" */
    private array $checkedPermissions = [];

    private AppointmentController $controller;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(AppointmentRepository::class);
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->em->method('getRepository')->willReturn($this->createMock(EntityRepository::class));

        $securityChecker = $this->createMock(SecurityCheckerInterface::class);
        $securityChecker->method('checkPermission')->willReturnCallback(
            function ($subject, $permission): bool {
                $this->checkedPermissions[] = $subject . ':' . $permission;
                if (in_array($permission, $this->deniedPermissions, true)) {
                    throw new AccessDeniedException();
                }

                return true;
            }
        );

        $this->controller = new AppointmentController(
            $this->repository,
            $securityChecker,
            $this->em,
            $this->createMock(AppointmentStatusSelect::class),
            $this->createMock(DomainEventCollectorInterface::class),
            $this->createMock(TrashManagerInterface::class),
            $this->createMock(AvailableTimeService::class),
            $this->createMock(MediaManagerInterface::class),
            $this->createMock(CategoryRepositoryInterface::class),
            $this->createMock(TagManagerInterface::class),
            $this->createMock(ColorPaletteProvider::class),
        );
    }

    // --- APP-R2-05: publish/unpublish needs "live" ---------------------------------------------

    public function testCreateWithPublishRequiresLivePermission(): void
    {
        $this->deniedPermissions = ['live'];
        $this->em->expects($this->never())->method('persist');
        $this->em->expects($this->never())->method('flush');

        $this->expectException(AccessDeniedException::class);
        $this->controller->create($this->jsonRequest('POST', ['title' => 'x'], ['action' => 'publish']));
    }

    public function testCreateWithoutPublishDoesNotRequireLivePermission(): void
    {
        $this->deniedPermissions = ['live'];

        $response = $this->controller->create($this->jsonRequest('POST', [
            'start' => '2026-03-05T10:00:00',
            'end' => '2026-03-05T11:00:00',
        ]));

        $this->assertSame(201, $response->getStatusCode());
        $this->assertNotContains(self::CONTEXT . ':live', $this->checkedPermissions);
    }

    public function testUpdateWithPublishRequiresLivePermission(): void
    {
        $this->deniedPermissions = ['live'];
        $this->repository->method('findOneByUuid')->willReturn($this->createAppointment());
        $this->em->expects($this->never())->method('flush');

        $this->expectException(AccessDeniedException::class);
        $this->controller->update('uuid-1', $this->jsonRequest('PUT', ['title' => 'x'], ['action' => 'publish']));
    }

    public function testPostTriggerPublishRequiresLivePermission(): void
    {
        $this->deniedPermissions = ['live'];
        $this->repository->expects($this->never())->method('findOneByUuid');

        $this->expectException(AccessDeniedException::class);
        $this->controller->postTriggerAction('uuid-1', $this->actionRequest('publish'));
    }

    public function testPostTriggerUnpublishRequiresLivePermission(): void
    {
        $this->deniedPermissions = ['live'];
        $this->repository->expects($this->never())->method('findOneByUuid');

        $this->expectException(AccessDeniedException::class);
        $this->controller->postTriggerAction('uuid-1', $this->actionRequest('unpublish'));
    }

    // --- APP-R2-14: POST publish copies the complete draft ------------------------------------

    public function testPostTriggerPublishWithoutTypeDoesNotFail(): void
    {
        $appointment = $this->createAppointment();
        $this->repository->method('findOneByUuid')->willReturn($appointment);

        $response = $this->controller->postTriggerAction($appointment->getId(), $this->actionRequest('publish'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertNotNull($this->findContent($appointment, DimensionContentInterface::STAGE_LIVE));
    }

    public function testPostTriggerPublishCopiesTypeAndCustomerToLive(): void
    {
        $appointment = $this->createAppointment();
        $draft = $this->findContent($appointment, DimensionContentInterface::STAGE_DRAFT);
        $draft->setType('consultation');
        $draft->setCustomerName('Jane Doe');
        $draft->setCustomerEmail('jane@example.com');
        $draft->setCustomerPhone('0123');
        $this->repository->method('findOneByUuid')->willReturn($appointment);

        $this->controller->postTriggerAction($appointment->getId(), $this->actionRequest('publish'));

        $live = $this->findContent($appointment, DimensionContentInterface::STAGE_LIVE);
        $this->assertNotNull($live);
        $this->assertSame('consultation', $live->getType());
        $this->assertSame('Jane Doe', $live->getCustomerName());
        $this->assertSame('jane@example.com', $live->getCustomerEmail());
        $this->assertSame('0123', $live->getCustomerPhone());
        $this->assertSame($draft->getStart(), $live->getStart());
    }

    // --- APP-R2-16: check-collision and validate-time need "view" -----------------------------

    public function testCheckCollisionRequiresViewPermission(): void
    {
        $this->deniedPermissions = ['view'];
        $this->repository->expects($this->never())->method('hasCollision');

        $this->expectException(AccessDeniedException::class);
        $this->controller->checkCollision(new Request([
            'start' => '2026-03-05T10:00:00',
            'end' => '2026-03-05T11:00:00',
            'resource' => 'res-1',
        ]));
    }

    public function testValidateTimeRequiresViewPermission(): void
    {
        $this->deniedPermissions = ['view'];

        $this->expectException(AccessDeniedException::class);
        $this->controller->validateTime(new Request(['datetime' => '2026-03-05T10:00:00']));
    }

    public function testCheckCollisionChecksViewOnAppointments(): void
    {
        $this->repository->method('hasCollision')->willReturn(true);

        $response = $this->controller->checkCollision(new Request([
            'start' => '2026-03-05T10:00:00',
            'end' => '2026-03-05T11:00:00',
            'resource' => 'res-1',
        ]));

        $this->assertContains(self::CONTEXT . ':view', $this->checkedPermissions);
        $this->assertSame(['collision' => true], json_decode((string) $response->getContent(), true));
    }

    // --- APP-R2-14: invalid input ends as 400 -------------------------------------------------

    public function testCreateRejectsInvalidJson(): void
    {
        $this->repository->expects($this->never())->method('hasCollision');

        $this->expectException(BadRequestHttpException::class);
        $this->controller->create(new Request([], [], [], [], [], [], '{"title": '));
    }

    public function testCreateRejectsEmptyBody(): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->controller->create(new Request([], [], [], [], [], [], ''));
    }

    public function testCreateRejectsScalarJson(): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->controller->create(new Request([], [], [], [], [], [], '"text"'));
    }

    public function testCreateRejectsInvalidStart(): void
    {
        $this->em->expects($this->never())->method('persist');

        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('"start"');
        $this->controller->create($this->jsonRequest('POST', ['start' => 'not a date', 'resource' => 'res-1']));
    }

    public function testCreateAllowsEmptyEnd(): void
    {
        $response = $this->controller->create($this->jsonRequest('POST', [
            'start' => '2026-03-05T10:00:00',
            'end' => null,
        ]));

        $this->assertSame(201, $response->getStatusCode());
    }

    public function testUpdateRejectsInvalidEnd(): void
    {
        $this->repository->method('findOneByUuid')->willReturn($this->createAppointment());
        $this->em->expects($this->never())->method('flush');

        $this->expectException(BadRequestHttpException::class);
        $this->controller->update('uuid-1', $this->jsonRequest('PUT', ['end' => '2026-13-45 99:99']));
    }

    public function testPatchStatusRejectsInvalidJson(): void
    {
        $this->repository->method('findOneByUuid')->willReturn($this->createAppointment());

        $this->expectException(BadRequestHttpException::class);
        $this->controller->patchStatus('uuid-1', new Request([], [], [], [], [], [], 'nope'));
    }

    public function testGetDefaultsRejectsInvalidTime(): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->controller->getDefaults(new Request(['date' => '2026-03-05', 'time' => 'abc']));
    }

    public function testGetDefaultsWithValidTime(): void
    {
        $response = $this->controller->getDefaults(new Request(['date' => '2026-03-05', 'time' => '10:30', 'duration' => 30]));

        $data = json_decode((string) $response->getContent(), true);
        $this->assertStringStartsWith('2026-03-05T10:30:00', $data['start']);
        $this->assertStringStartsWith('2026-03-05T11:00:00', $data['end']);
    }

    // --- APP-R2-11: bringing back a cancelled appointment checks for collisions -----------------

    public function testPatchStatusReactivationWithCollisionIsRejected(): void
    {
        $appointment = $this->createAppointment('cancelled');
        $this->repository->method('findOneByUuid')->willReturn($appointment);
        $this->repository->expects($this->once())
            ->method('hasCollision')
            ->with(
                $this->anything(),
                $this->isInstanceOf(\DateTimeInterface::class),
                $this->isInstanceOf(\DateTimeInterface::class),
                $appointment->getId()
            )
            ->willReturn(true);
        $this->em->expects($this->never())->method('flush');

        $this->expectException(AppointmentCollisionException::class);
        $this->controller->patchStatus($appointment->getId(), $this->jsonRequest('PATCH', ['status' => 'scheduled']));
    }

    public function testPatchStatusReactivationWithoutCollisionSucceeds(): void
    {
        $appointment = $this->createAppointment('cancelled');
        $this->repository->method('findOneByUuid')->willReturn($appointment);
        $this->repository->method('hasCollision')->willReturn(false);
        $this->em->expects($this->once())->method('flush');

        $this->controller->patchStatus($appointment->getId(), $this->jsonRequest('PATCH', ['status' => 'scheduled']));

        $this->assertSame('scheduled', $this->findContent($appointment, DimensionContentInterface::STAGE_DRAFT)->getStatus());
    }

    public function testPatchStatusCancellingDoesNotCheckCollision(): void
    {
        $appointment = $this->createAppointment('scheduled');
        $this->repository->method('findOneByUuid')->willReturn($appointment);
        $this->repository->expects($this->never())->method('hasCollision');

        $this->controller->patchStatus($appointment->getId(), $this->jsonRequest('PATCH', ['status' => 'cancelled']));

        $this->assertSame('cancelled', $this->findContent($appointment, DimensionContentInterface::STAGE_DRAFT)->getStatus());
    }

    public function testPatchStatusBetweenActiveStatusesDoesNotCheckCollision(): void
    {
        $appointment = $this->createAppointment('scheduled');
        $this->repository->method('findOneByUuid')->willReturn($appointment);
        $this->repository->expects($this->never())->method('hasCollision');

        $this->controller->patchStatus($appointment->getId(), $this->jsonRequest('PATCH', ['status' => 'arrived']));

        $this->assertSame('arrived', $this->findContent($appointment, DimensionContentInterface::STAGE_DRAFT)->getStatus());
    }

    public function testBulkArrivedReactivationWithCollisionIsRejected(): void
    {
        $appointment = $this->createAppointment('cancelled');
        $this->repository->method('findOneByUuid')->willReturn($appointment);
        $this->repository->method('hasCollision')->willReturn(true);
        $this->em->expects($this->never())->method('flush');

        $this->expectException(AppointmentCollisionException::class);
        $this->controller->bulkArrived($this->jsonRequest('POST', ['ids' => [$appointment->getId()]]));
    }

    public function testBulkCompletedReactivationWithCollisionIsRejected(): void
    {
        $appointment = $this->createAppointment('deleted');
        $this->repository->method('findOneByUuid')->willReturn($appointment);
        $this->repository->method('hasCollision')->willReturn(true);
        $this->em->expects($this->never())->method('flush');

        $this->expectException(AppointmentCollisionException::class);
        $this->controller->bulkCompleted($this->jsonRequest('POST', ['ids' => [$appointment->getId()]]));
    }

    // --- helpers -------------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $query
     */
    private function jsonRequest(string $method, array $body, array $query = []): Request
    {
        $request = new Request($query, [], [], [], [], [], json_encode($body, \JSON_THROW_ON_ERROR));
        $request->setMethod($method);

        return $request;
    }

    private function actionRequest(string $action): Request
    {
        $request = new Request(['action' => $action, 'locale' => 'de']);
        $request->setMethod('POST');

        return $request;
    }

    private function createAppointment(string $status = 'scheduled'): Appointment
    {
        $appointment = new Appointment();
        $draft = new AppointmentDimensionContent($appointment);
        $draft->setLocale('de');
        $draft->setStage(DimensionContentInterface::STAGE_DRAFT);
        $draft->setStatus($status);
        $draft->setStart(new \DateTime('2026-03-05 10:00'));
        $draft->setEnd(new \DateTime('2026-03-05 11:00'));
        $draft->setAppointmentResource(new Resource());
        $appointment->addDimensionContent($draft);

        return $appointment;
    }

    private function findContent(Appointment $appointment, string $stage): ?AppointmentDimensionContent
    {
        foreach ($appointment->getDimensionContents() as $content) {
            if ($content->getStage() === $stage
                && $content->getVersion() === DimensionContentInterface::CURRENT_VERSION
            ) {
                return $content;
            }
        }

        return null;
    }
}
