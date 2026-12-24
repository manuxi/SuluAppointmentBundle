<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Exception;

use Doctrine\Common\Collections\Collection;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Entity\ResourceDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use Sulu\Content\Domain\Model\DimensionContentInterface;

/**
 * A sub-appointment cannot take its slot because another sub-appointment of
 * the same resource occupies it (HTTP 409). The message names both.
 */
class SubAppointmentCollisionException extends AppointmentCollisionException
{
    /** The appointment goes back to "scheduled" and brings a cancelled sub-appointment back. */
    public const KEY_RESCHEDULE = 'sulu_appointment.errors.sub_appointment_collision';
    /** A cancelled sub-appointment gets an occupying status again. */
    public const KEY_REACTIVATE = 'sulu_appointment.errors.sub_appointment_reactivation_collision';
    /** A sub-appointment is created or moved into an occupied slot. */
    public const KEY_SLOT = 'sulu_appointment.errors.sub_appointment_slot_collision';

    private string $translationKey = self::KEY_SLOT;
    private string $subDescription = '';
    private string $otherDescription = '';

    public static function onReschedule(SubAppointment $sub, SubAppointment $other, ?string $locale = null): self
    {
        return self::create(
            self::KEY_RESCHEDULE,
            'The appointment cannot be set back to "scheduled": its cancelled sub-appointment %s would collide with sub-appointment %s.',
            self::describe($sub, $locale, false),
            self::describe($other, $locale, $other->getAppointment() !== $sub->getAppointment())
        );
    }

    public static function onReactivation(SubAppointment $sub, SubAppointment $other, ?string $locale = null): self
    {
        return self::create(
            self::KEY_REACTIVATE,
            'The cancelled sub-appointment %s cannot be reactivated: it would collide with sub-appointment %s.',
            self::describe($sub, $locale, false),
            self::describe($other, $locale, $other->getAppointment() !== $sub->getAppointment())
        );
    }

    public static function forSlot(SubAppointment $sub, SubAppointment $other, ?string $locale = null): self
    {
        return self::create(
            self::KEY_SLOT,
            'Sub-appointment %s collides with sub-appointment %s.',
            self::describe($sub, $locale, false),
            self::describe($other, $locale, $other->getAppointment() !== $sub->getAppointment())
        );
    }

    /**
     * For a sub-appointment that does not exist yet (no ID).
     */
    public static function forNewSlot(
        Resource $resource,
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        SubAppointment $other,
        ?string $locale = null
    ): self {
        return self::create(
            self::KEY_SLOT,
            'Sub-appointment %s collides with sub-appointment %s.',
            self::describeSlot($resource, $start, $end, $locale),
            self::describe($other, $locale, true)
        );
    }

    /**
     * @deprecated since 1.0.5, use onReschedule()
     */
    public static function between(SubAppointment $sub, SubAppointment $other): self
    {
        @trigger_error(\sprintf('Since manuxi/sulu-appointment-bundle 1.0.5: Calling "%s()" is deprecated, use "%s::onReschedule()" instead.', __METHOD__, self::class), \E_USER_DEPRECATED);

        return self::onReschedule($sub, $other);
    }

    public function getMessageTranslationKey(): string
    {
        return $this->translationKey;
    }

    public function getMessageTranslationParameters(): array
    {
        return [
            '{sub}' => $this->subDescription,
            '{other}' => $this->otherDescription,
        ];
    }

    private static function create(string $key, string $message, string $subDescription, string $otherDescription): self
    {
        $exception = new self(sprintf($message, $subDescription, $otherDescription));
        $exception->translationKey = $key;
        $exception->subDescription = $subDescription;
        $exception->otherDescription = $otherDescription;

        return $exception;
    }

    /**
     * "#12 Room 1, 2026-12-23 10:00–10:30", optionally with the title of the
     * appointment it belongs to.
     */
    private static function describe(SubAppointment $sub, ?string $locale, bool $withAppointment): string
    {
        $description = self::describeSlot($sub->getResource(), $sub->getStart(), $sub->getEnd(), $locale);
        if ($sub->getId() !== null) {
            $description = '#' . $sub->getId() . ' ' . $description;
        }

        if ($withAppointment) {
            $content = self::currentDraft($sub->getAppointment()->getDimensionContents(), $locale);
            $title = $content instanceof AppointmentDimensionContent ? $content->getTitle() : null;
            if ($title) {
                $description .= sprintf(' ("%s")', $title);
            }
        }

        return $description;
    }

    /**
     * "Room 1, 2026-12-23 10:00–10:30"; the end with its date when it is on another day.
     */
    private static function describeSlot(
        Resource $resource,
        ?\DateTimeInterface $start,
        ?\DateTimeInterface $end,
        ?string $locale
    ): string {
        $content = self::currentDraft($resource->getDimensionContents(), $locale);
        $resourceName = $content instanceof ResourceDimensionContent ? (string) $content->getTitle() : '';

        $sameDay = $start && $end && $start->format('Y-m-d') === $end->format('Y-m-d');
        $slot = sprintf(
            '%s–%s',
            $start?->format('Y-m-d H:i') ?? '?',
            $end?->format($sameDay ? 'H:i' : 'Y-m-d H:i') ?? '?'
        );

        return $resourceName !== '' ? $resourceName . ', ' . $slot : $slot;
    }

    /**
     * The current draft row (version 0) in the given locale, else the current
     * draft row of another locale. Version snapshots are never used.
     *
     * @param Collection<int, DimensionContentInterface> $contents
     */
    private static function currentDraft(Collection $contents, ?string $locale): ?DimensionContentInterface
    {
        $localized = null;
        $unlocalized = null;

        foreach ($contents as $content) {
            if ($content->getStage() !== DimensionContentInterface::STAGE_DRAFT
                || $content->getVersion() !== DimensionContentInterface::CURRENT_VERSION
            ) {
                continue;
            }

            if ($locale !== null && $content->getLocale() === $locale) {
                return $content;
            }

            // Fallback: a translated row (it has the title) before the unlocalized one.
            if ($content->getLocale() !== null) {
                $localized ??= $content;
            } else {
                $unlocalized ??= $content;
            }
        }

        return $localized ?? $unlocalized;
    }
}
