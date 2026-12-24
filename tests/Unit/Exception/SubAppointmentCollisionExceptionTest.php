<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Exception;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Entity\ResourceDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use Manuxi\SuluAppointmentBundle\Exception\SubAppointmentCollisionException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SubAppointmentCollisionException::class)]
class SubAppointmentCollisionExceptionTest extends TestCase
{
    private Resource $room;

    protected function setUp(): void
    {
        $this->room = new Resource();
        // Snapshot and live row come first: they must not be used for the name.
        $this->resourceContent($this->room, 'de', 'draft', 'Old room name', 1700000000);
        $this->resourceContent($this->room, 'de', 'live', 'Published room name');
        $this->resourceContent($this->room, 'en', 'draft', 'Room 1');
        $this->resourceContent($this->room, 'de', 'draft', 'Raum 1');
    }

    public function testNamesTheCurrentDraftInTheRequestLocale(): void
    {
        [$sub, $other] = $this->pair();

        $exception = SubAppointmentCollisionException::onReschedule($sub, $other, 'de');

        $this->assertSame([
            '{sub}' => '#3 Raum 1, 2026-12-23 10:00–10:30',
            '{other}' => '#7 Raum 1, 2026-12-23 10:15–10:45 ("Termin B")',
        ], $exception->getMessageTranslationParameters());
        $this->assertSame(409, $exception->getStatusCode());
    }

    public function testFallsBackToTheCurrentDraftOfAnotherLocale(): void
    {
        [$sub, $other] = $this->pair();

        $exception = SubAppointmentCollisionException::forSlot($sub, $other, 'fr');

        $this->assertStringContainsString('Room 1', $exception->getMessageTranslationParameters()['{sub}']);
    }

    public function testEachOccasionHasItsOwnTranslationKey(): void
    {
        [$sub, $other] = $this->pair();

        $this->assertSame(
            'sulu_appointment.errors.sub_appointment_collision',
            SubAppointmentCollisionException::onReschedule($sub, $other)->getMessageTranslationKey()
        );
        $this->assertSame(
            'sulu_appointment.errors.sub_appointment_reactivation_collision',
            SubAppointmentCollisionException::onReactivation($sub, $other)->getMessageTranslationKey()
        );
        $this->assertSame(
            'sulu_appointment.errors.sub_appointment_slot_collision',
            SubAppointmentCollisionException::forSlot($sub, $other)->getMessageTranslationKey()
        );
    }

    public function testNewSubAppointmentIsDescribedByItsSlot(): void
    {
        [, $other] = $this->pair();

        $exception = SubAppointmentCollisionException::forNewSlot(
            $this->room,
            new \DateTime('2026-12-23 10:00'),
            new \DateTime('2026-12-24 09:00'),
            $other,
            'de'
        );

        $this->assertSame(SubAppointmentCollisionException::KEY_SLOT, $exception->getMessageTranslationKey());
        $this->assertSame([
            '{sub}' => 'Raum 1, 2026-12-23 10:00–2026-12-24 09:00',
            '{other}' => '#7 Raum 1, 2026-12-23 10:15–10:45 ("Termin B")',
        ], $exception->getMessageTranslationParameters());
    }

    public function testFallbackPrefersATranslatedRowOverTheUnlocalizedOne(): void
    {
        $room = new Resource();
        $this->resourceContent($room, null, 'draft', '');
        $this->resourceContent($room, 'en', 'draft', 'Room 1');
        $other = $this->sub($this->appointment('Termin B'), 7, '2026-12-23 10:15', '2026-12-23 10:45');

        $exception = SubAppointmentCollisionException::forNewSlot(
            $room,
            new \DateTime('2026-12-23 10:00'),
            new \DateTime('2026-12-23 10:30'),
            $other,
            'fr'
        );

        $this->assertSame('Room 1, 2026-12-23 10:00–10:30', $exception->getMessageTranslationParameters()['{sub}']);
    }

    public function testBetweenIsKeptAsDeprecatedAliasOfOnReschedule(): void
    {
        [$sub, $other] = $this->pair();

        $this->expectUserDeprecationMessage(\sprintf(
            'Since manuxi/sulu-appointment-bundle 1.0.5: Calling "%s::between()" is deprecated, use "%s::onReschedule()" instead.',
            SubAppointmentCollisionException::class,
            SubAppointmentCollisionException::class
        ));

        $exception = SubAppointmentCollisionException::between($sub, $other);

        $this->assertSame(SubAppointmentCollisionException::KEY_RESCHEDULE, $exception->getMessageTranslationKey());
    }

    /**
     * @return array{SubAppointment, SubAppointment}
     */
    private function pair(): array
    {
        $sub = $this->sub($this->appointment('Termin A'), 3, '2026-12-23 10:00', '2026-12-23 10:30');
        $other = $this->sub($this->appointment('Termin B'), 7, '2026-12-23 10:15', '2026-12-23 10:45');

        return [$sub, $other];
    }

    private function appointment(string $title): Appointment
    {
        $appointment = new Appointment();
        $snapshot = new AppointmentDimensionContent($appointment);
        $snapshot->setLocale('de');
        $snapshot->setStage('draft');
        $snapshot->setVersion(1700000000);
        $snapshot->setTitle('Old title');
        $appointment->addDimensionContent($snapshot);

        $content = new AppointmentDimensionContent($appointment);
        $content->setLocale('de');
        $content->setStage('draft');
        $content->setTitle($title);
        $appointment->addDimensionContent($content);

        return $appointment;
    }

    private function sub(Appointment $appointment, int $id, string $start, string $end): SubAppointment
    {
        $sub = new SubAppointment($appointment, $this->room);
        (new \ReflectionProperty(SubAppointment::class, 'id'))->setValue($sub, $id);
        $sub->setStart(new \DateTime($start));
        $sub->setEnd(new \DateTime($end));

        return $sub;
    }

    private function resourceContent(Resource $resource, ?string $locale, string $stage, string $title, int $version = 0): void
    {
        $content = new ResourceDimensionContent($resource);
        $content->setLocale($locale);
        $content->setStage($stage);
        $content->setVersion($version);
        $content->setTitle($title);
        $resource->addDimensionContent($content);
    }
}
