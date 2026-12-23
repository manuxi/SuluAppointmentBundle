<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\EventSubscriber;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\UnitOfWork;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentStatusLog;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Entity\ResourceDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use Manuxi\SuluAppointmentBundle\EventSubscriber\AppointmentStatusSubscriber;
use Manuxi\SuluAppointmentBundle\Exception\AppointmentCollisionException;
use Manuxi\SuluAppointmentBundle\Exception\SubAppointmentCollisionException;
use Manuxi\SuluAppointmentBundle\Repository\SubAppointmentRepository;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Doctrine's flush is replayed by hand: onFlush, preUpdate for every changed
 * entity, postFlush. A flush that postFlush starts takes the next entry of
 * $nestedFlushes as its changes.
 */
#[CoversClass(AppointmentStatusSubscriber::class)]
class AppointmentStatusSubscriberTest extends TestCase
{
    private SubAppointmentRepository&MockObject $subRepository;
    private EntityManagerInterface&MockObject $em;
    private AppointmentStatusSubscriber $subscriber;
    private Resource $room;

    /** @var list<array{object, array<string, array{mixed, mixed}>}> */
    private array $currentUpdates = [];

    /** @var list<list<array{object, array<string, array{mixed, mixed}>}>> */
    private array $nestedFlushes = [];

    /** @var list<object> */
    private array $persisted = [];

    protected function setUp(): void
    {
        $this->subRepository = $this->createMock(SubAppointmentRepository::class);

        $unitOfWork = $this->createMock(UnitOfWork::class);
        $unitOfWork->method('getScheduledEntityUpdates')->willReturnCallback(
            fn (): array => array_map(fn (array $update): object => $update[0], $this->currentUpdates)
        );
        $unitOfWork->method('getEntityChangeSet')->willReturnCallback(function (object $entity): array {
            foreach ($this->currentUpdates as [$changed, $changeSet]) {
                if ($changed === $entity) {
                    return $changeSet;
                }
            }

            return [];
        });

        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->em->method('getUnitOfWork')->willReturn($unitOfWork);
        $this->em->method('getRepository')->with(SubAppointment::class)->willReturn($this->subRepository);
        $this->em->method('persist')->willReturnCallback(function (object $entity): void {
            $this->persisted[] = $entity;
        });
        $this->em->method('flush')->willReturnCallback(function (): void {
            $this->flush(array_shift($this->nestedFlushes) ?? []);
        });

        $this->subscriber = new AppointmentStatusSubscriber($this->createMock(Security::class));

        $this->room = new Resource();
        $roomContent = new ResourceDimensionContent($this->room);
        $roomContent->setLocale('de');
        $roomContent->setStage('draft');
        $roomContent->setTitle('Room 1');
        $this->room->addDimensionContent($roomContent);
    }

    public function testRescheduleIsRejectedWhenACancelledSubAppointmentSlotIsTaken(): void
    {
        [$appointment, $content] = $this->appointment('Parent', 'cancelled');
        $sub = $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_CANCELLED);

        [$otherAppointment] = $this->appointment('Other booking', 'scheduled');
        $other = $this->sub($otherAppointment, 7, '2026-12-23 10:15', '2026-12-23 10:45', SubAppointment::STATUS_SCHEDULED);

        $this->subRepository->expects($this->once())
            ->method('findGlobalCollision')
            ->with($this->room->getId(), $sub->getStart(), $sub->getEnd(), 3)
            ->willReturn($other);

        try {
            $this->flush([$this->statusChange($content, 'scheduled')]);
            $this->fail('Expected a sub-appointment collision.');
        } catch (SubAppointmentCollisionException $exception) {
            $this->assertInstanceOf(AppointmentCollisionException::class, $exception);
            $this->assertSame(409, $exception->getStatusCode());
            $this->assertSame(SubAppointmentCollisionException::KEY_RESCHEDULE, $exception->getMessageTranslationKey());
            $this->assertSame([
                '{sub}' => '#3 Room 1, 2026-12-23 10:00–10:30',
                '{other}' => '#7 Room 1, 2026-12-23 10:15–10:45 ("Other booking")',
            ], $exception->getMessageTranslationParameters());
        }

        // Rejected in onFlush, before anything is written or logged.
        $this->assertSame([], $this->persisted);
        $this->assertSame(SubAppointment::STATUS_CANCELLED, $sub->getStatus());
    }

    public function testRescheduleIsRejectedWhenTwoCancelledSubAppointmentsWouldOverlap(): void
    {
        [$appointment, $content] = $this->appointment('Parent', 'cancelled');
        $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_CANCELLED);
        $this->sub($appointment, 4, '2026-12-23 10:20', '2026-12-23 10:50', SubAppointment::STATUS_CANCELLED);
        $this->subRepository->method('findGlobalCollision')->willReturn(null);

        $this->expectException(SubAppointmentCollisionException::class);
        $this->expectExceptionMessage('its cancelled sub-appointment #4 Room 1, 2026-12-23 10:20–10:50 would collide with sub-appointment #3 Room 1, 2026-12-23 10:00–10:30.');

        $this->flush([$this->statusChange($content, 'scheduled')]);
    }

    public function testRescheduleBringsCancelledSubAppointmentsBackWhenTheirSlotsAreFree(): void
    {
        [$appointment, $content] = $this->appointment('Parent', 'cancelled');
        $first = $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_CANCELLED);
        $second = $this->sub($appointment, 4, '2026-12-23 10:30', '2026-12-23 11:00', SubAppointment::STATUS_CANCELLED);
        $this->subRepository->expects($this->exactly(2))->method('findGlobalCollision')->willReturn(null);

        // The cascade's own flush writes both sub-appointments.
        $this->nestedFlushes[] = [
            [$first, ['status' => ['cancelled', 'scheduled']]],
            [$second, ['status' => ['cancelled', 'scheduled']]],
        ];

        $this->flush([$this->statusChange($content, 'scheduled')]);

        $this->assertSame(SubAppointment::STATUS_SCHEDULED, $first->getStatus());
        $this->assertSame(SubAppointment::STATUS_SCHEDULED, $second->getStatus());
    }

    public function testRescheduleIsCheckedOncePerAppointmentAndFlush(): void
    {
        [$appointment, $draft] = $this->appointment('Parent', 'cancelled');
        $live = new AppointmentDimensionContent($appointment);
        $live->setLocale('de');
        $live->setStage('live');
        $live->setStatus('cancelled');
        $appointment->addDimensionContent($live);
        $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_CANCELLED);

        $this->subRepository->expects($this->once())->method('findGlobalCollision')->willReturn(null);

        $this->subscriber->onFlush($this->onFlushArgs([
            $this->statusChange($draft, 'scheduled'),
            $this->statusChange($live, 'scheduled'),
        ]));
    }

    public function testOnlyCancelledSubAppointmentsAreChecked(): void
    {
        [$appointment, $content] = $this->appointment('Parent', 'completed');
        $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_COMPLETED);
        $this->sub($appointment, 4, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_SCHEDULED);
        $this->subRepository->expects($this->never())->method('findGlobalCollision');

        $this->subscriber->onFlush($this->onFlushArgs([$this->statusChange($content, 'scheduled')]));
    }

    public function testOtherStatusChangesAreNotChecked(): void
    {
        [$appointment, $content] = $this->appointment('Parent', 'scheduled');
        $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_CANCELLED);
        $this->subRepository->expects($this->never())->method('findGlobalCollision');

        $this->subscriber->onFlush($this->onFlushArgs([$this->statusChange($content, 'cancelled')]));
    }

    /**
     * A user sets a waiting sub-appointment back to "scheduled". The parent is
     * recalculated to "scheduled" in postFlush and written in a nested flush.
     * That automatic change must neither bring the cancelled sibling back nor
     * run the collision check, and both status logs are written.
     */
    public function testRecalculatedParentStatusNeitherCascadesNorChecksCollisions(): void
    {
        [$appointment, $content] = $this->appointment('Parent', 'arrived');
        $waiting = $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_WAITING);
        $cancelled = $this->sub($appointment, 4, '2026-12-23 11:00', '2026-12-23 11:30', SubAppointment::STATUS_CANCELLED);

        $this->subRepository->expects($this->never())->method('findGlobalCollision');

        // Nested flush started by postFlush: writes the recalculated parent row.
        $this->nestedFlushes[] = [[$content, ['status' => ['arrived', 'scheduled']]]];

        $waiting->setStatus(SubAppointment::STATUS_SCHEDULED);
        $this->flush([[$waiting, ['status' => ['waiting', 'scheduled']]]]);

        $this->assertSame('scheduled', $content->getStatus());
        $this->assertSame(SubAppointment::STATUS_CANCELLED, $cancelled->getStatus());

        $logs = array_values(array_filter($this->persisted, fn (object $o): bool => $o instanceof AppointmentStatusLog));
        $this->assertCount(2, $logs);
    }

    public function testMissingCollisionRepositoryIsAnError(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $unitOfWork = $this->createMock(UnitOfWork::class);
        [$appointment, $content] = $this->appointment('Parent', 'cancelled');
        $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_CANCELLED);
        $content->setStatus('scheduled');
        $unitOfWork->method('getScheduledEntityUpdates')->willReturn([$content]);
        $unitOfWork->method('getEntityChangeSet')->willReturn(['status' => ['cancelled', 'scheduled']]);
        $em->method('getUnitOfWork')->willReturn($unitOfWork);
        $em->method('getRepository')->willReturn($this->createMock(EntityRepository::class));

        $this->expectException(\LogicException::class);

        $this->subscriber->onFlush(new OnFlushEventArgs($em));
    }

    /**
     * @param list<array{object, array<string, array{mixed, mixed}>}> $updates
     */
    private function flush(array $updates): void
    {
        $this->subscriber->onFlush($this->onFlushArgs($updates));

        foreach ($updates as [$entity, $changeSet]) {
            $this->subscriber->preUpdate(new PreUpdateEventArgs($entity, $this->em, $changeSet));
        }

        $this->currentUpdates = [];
        $this->subscriber->postFlush(new PostFlushEventArgs($this->em));
    }

    /**
     * @param list<array{object, array<string, array{mixed, mixed}>}> $updates
     */
    private function onFlushArgs(array $updates): OnFlushEventArgs
    {
        $this->currentUpdates = $updates;

        return new OnFlushEventArgs($this->em);
    }

    /**
     * @return array{AppointmentDimensionContent, array<string, array{mixed, mixed}>}
     */
    private function statusChange(AppointmentDimensionContent $content, string $new): array
    {
        $old = $content->getStatus();
        $content->setStatus($new);

        return [$content, ['status' => [$old, $new]]];
    }

    /**
     * @return array{Appointment, AppointmentDimensionContent}
     */
    private function appointment(string $title, string $status): array
    {
        $appointment = new Appointment();
        $content = new AppointmentDimensionContent($appointment);
        $content->setLocale('de');
        $content->setStage('draft');
        $content->setTitle($title);
        $content->setStatus($status);
        $appointment->addDimensionContent($content);

        return [$appointment, $content];
    }

    private function sub(Appointment $appointment, int $id, string $start, string $end, string $status): SubAppointment
    {
        $sub = new SubAppointment($appointment, $this->room);
        (new \ReflectionProperty(SubAppointment::class, 'id'))->setValue($sub, $id);
        $sub->setStart(new \DateTime($start));
        $sub->setEnd(new \DateTime($end));
        $sub->setStatus($status);
        $appointment->addSubAppointment($sub);

        return $sub;
    }
}
