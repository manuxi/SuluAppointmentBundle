<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\EventSubscriber;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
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

#[CoversClass(AppointmentStatusSubscriber::class)]
#[CoversClass(SubAppointmentCollisionException::class)]
class AppointmentStatusSubscriberTest extends TestCase
{
    private SubAppointmentRepository&MockObject $subRepository;
    private EntityManagerInterface&MockObject $em;
    private AppointmentStatusSubscriber $subscriber;
    private Resource $room;

    protected function setUp(): void
    {
        $this->subRepository = $this->createMock(SubAppointmentRepository::class);
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->em->method('getRepository')->with(SubAppointment::class)->willReturn($this->subRepository);

        $this->subscriber = new AppointmentStatusSubscriber($this->createMock(Security::class));

        $this->room = new Resource();
        $roomContent = new ResourceDimensionContent($this->room);
        $roomContent->setTitle('Room 1');
        $this->room->addDimensionContent($roomContent);
    }

    public function testRescheduleIsRejectedWhenACancelledSubAppointmentSlotIsTaken(): void
    {
        [$appointment, $content] = $this->appointment('Parent');
        $sub = $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_CANCELLED);

        [$otherAppointment] = $this->appointment('Other booking');
        $other = $this->sub($otherAppointment, 7, '2026-12-23 10:15', '2026-12-23 10:45', SubAppointment::STATUS_SCHEDULED);

        $this->subRepository->expects($this->once())
            ->method('findGlobalCollision')
            ->with($this->room->getId(), $sub->getStart(), $sub->getEnd(), 3)
            ->willReturn($other);

        try {
            $this->subscriber->preUpdate($this->statusChange($content, 'cancelled', 'scheduled'));
            $this->fail('Expected a sub-appointment collision.');
        } catch (SubAppointmentCollisionException $exception) {
            $this->assertInstanceOf(AppointmentCollisionException::class, $exception);
            $this->assertSame(409, $exception->getStatusCode());
            $this->assertSame('sulu_appointment.errors.sub_appointment_collision', $exception->getMessageTranslationKey());
            $this->assertSame([
                '{sub}' => '#3 Room 1, 2026-12-23 10:00–10:30',
                '{other}' => '#7 Room 1, 2026-12-23 10:15–10:45 ("Other booking")',
            ], $exception->getMessageTranslationParameters());
            $this->assertStringContainsString('#3', $exception->getMessage());
            $this->assertStringContainsString('#7', $exception->getMessage());
        }
    }

    public function testRescheduleIsRejectedWhenTwoCancelledSubAppointmentsWouldOverlap(): void
    {
        [$appointment, $content] = $this->appointment('Parent');
        $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_CANCELLED);
        $this->sub($appointment, 4, '2026-12-23 10:20', '2026-12-23 10:50', SubAppointment::STATUS_CANCELLED);
        $this->subRepository->method('findGlobalCollision')->willReturn(null);

        $this->expectException(SubAppointmentCollisionException::class);
        $this->expectExceptionMessage('Sub-appointment #4 Room 1, 2026-12-23 10:20–10:50 collides with sub-appointment #3 Room 1, 2026-12-23 10:00–10:30.');

        $this->subscriber->preUpdate($this->statusChange($content, 'cancelled', 'scheduled'));
    }

    public function testRescheduleIsAllowedWhenTheSlotsAreFree(): void
    {
        [$appointment, $content] = $this->appointment('Parent');
        $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_CANCELLED);
        $this->sub($appointment, 4, '2026-12-23 10:30', '2026-12-23 11:00', SubAppointment::STATUS_CANCELLED);
        $this->subRepository->expects($this->exactly(2))->method('findGlobalCollision')->willReturn(null);

        $this->subscriber->preUpdate($this->statusChange($content, 'cancelled', 'scheduled'));
        $this->addToAssertionCount(1);
    }

    public function testOnlyCancelledSubAppointmentsAreChecked(): void
    {
        [$appointment, $content] = $this->appointment('Parent');
        $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_COMPLETED);
        $this->sub($appointment, 4, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_SCHEDULED);
        $this->subRepository->expects($this->never())->method('findGlobalCollision');

        $this->subscriber->preUpdate($this->statusChange($content, 'completed', 'scheduled'));
    }

    public function testOtherStatusChangesAreNotChecked(): void
    {
        [$appointment, $content] = $this->appointment('Parent');
        $this->sub($appointment, 3, '2026-12-23 10:00', '2026-12-23 10:30', SubAppointment::STATUS_CANCELLED);
        $this->subRepository->expects($this->never())->method('findGlobalCollision');

        $this->subscriber->preUpdate($this->statusChange($content, 'scheduled', 'cancelled'));
    }

    /**
     * @return array{Appointment, AppointmentDimensionContent}
     */
    private function appointment(string $title): array
    {
        $appointment = new Appointment();
        $content = new AppointmentDimensionContent($appointment);
        $content->setTitle($title);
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

    private function statusChange(AppointmentDimensionContent $content, string $old, string $new): PreUpdateEventArgs
    {
        $content->setStatus($new);
        $changeSet = ['status' => [$old, $new]];

        return new PreUpdateEventArgs($content, $this->em, $changeSet);
    }
}
