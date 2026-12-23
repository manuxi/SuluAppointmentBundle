<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Exception;

use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;

/**
 * A sub-appointment cannot be brought back because its slot is taken by
 * another sub-appointment of the same resource. Names both of them.
 */
class SubAppointmentCollisionException extends AppointmentCollisionException
{
    private string $subDescription = '';
    private string $otherDescription = '';

    public static function between(SubAppointment $sub, SubAppointment $other): self
    {
        $subDescription = self::describe($sub, false);
        $otherDescription = self::describe($other, $other->getAppointment() !== $sub->getAppointment());

        $exception = new self(sprintf(
            'Sub-appointment %s collides with sub-appointment %s.',
            $subDescription,
            $otherDescription
        ));
        $exception->subDescription = $subDescription;
        $exception->otherDescription = $otherDescription;

        return $exception;
    }

    public function getMessageTranslationKey(): string
    {
        return 'sulu_appointment.errors.sub_appointment_collision';
    }

    public function getMessageTranslationParameters(): array
    {
        return [
            '{sub}' => $this->subDescription,
            '{other}' => $this->otherDescription,
        ];
    }

    /**
     * "#12 Room 1, 2026-12-23 10:00–10:30", optionally with the title of the
     * appointment it belongs to.
     */
    private static function describe(SubAppointment $sub, bool $withAppointment): string
    {
        $resourceContent = $sub->getResource()->getDimensionContents()->first();
        $resourceName = $resourceContent && method_exists($resourceContent, 'getTitle')
            ? (string) $resourceContent->getTitle()
            : '';

        $parts = ['#' . ($sub->getId() ?? '?')];
        if ($resourceName !== '') {
            $parts[] = $resourceName . ',';
        }
        $start = $sub->getStart();
        $end = $sub->getEnd();
        $sameDay = $start && $end && $start->format('Y-m-d') === $end->format('Y-m-d');
        $parts[] = sprintf(
            '%s–%s',
            $start?->format('Y-m-d H:i') ?? '?',
            $end?->format($sameDay ? 'H:i' : 'Y-m-d H:i') ?? '?'
        );

        $description = implode(' ', $parts);

        if ($withAppointment) {
            $appointmentContent = $sub->getAppointment()->getDimensionContents()->first();
            $title = $appointmentContent instanceof AppointmentDimensionContent ? $appointmentContent->getTitle() : null;
            if ($title) {
                $description .= sprintf(' ("%s")', $title);
            }
        }

        return $description;
    }
}
