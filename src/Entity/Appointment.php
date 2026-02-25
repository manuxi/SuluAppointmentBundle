<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Sulu\Content\Domain\Model\ContentRichEntityInterface;
use Sulu\Content\Domain\Model\ContentRichEntityTrait;
use Sulu\Content\Domain\Model\DimensionContentInterface;
use Symfony\Component\Uid\Uuid;

/**
 * @implements ContentRichEntityInterface<AppointmentDimensionContent>
 */
class Appointment implements ContentRichEntityInterface
{
    /**
     * @phpstan-use ContentRichEntityTrait<AppointmentDimensionContent>
     */
    use ContentRichEntityTrait;

    public const RESOURCE_KEY = 'appointments';
    public const TEMPLATE_TYPE = 'appointment';
    public const SECURITY_CONTEXT = 'sulu.appointments.appointments';

    protected string $uuid;

    /** @var Collection<int, SubAppointment> */
    protected Collection $subAppointments;

    public function __construct(?string $uuid = null)
    {
        $this->uuid = $uuid ?: Uuid::v7()->toRfc4122();
        $this->initializeDimensionContents();
        $this->subAppointments = new ArrayCollection();
    }

    public function getId(): string
    {
        return $this->uuid;
    }

    public function setUuid(string $uuid): self
    {
        $this->uuid = $uuid;
        return $this;
    }

    public function createDimensionContent(): DimensionContentInterface
    {
        return new AppointmentDimensionContent($this);
    }

    /**
     * @return Collection<int, SubAppointment>
     */
    public function getSubAppointments(): Collection
    {
        return $this->subAppointments;
    }

    public function addSubAppointment(SubAppointment $subAppointment): self
    {
        if (!$this->subAppointments->contains($subAppointment)) {
            $this->subAppointments->add($subAppointment);
            $subAppointment->setAppointment($this);
        }
        return $this;
    }

    public function removeSubAppointment(SubAppointment $subAppointment): self
    {
        $this->subAppointments->removeElement($subAppointment);
        return $this;
    }

    public function getSubAppointmentCount(): int
    {
        return $this->subAppointments->count();
    }

    public function getSubAppointmentCompletedCount(): int
    {
        return $this->subAppointments->filter(
            fn(SubAppointment $sub) => $sub->isCompleted()
        )->count();
    }

    public function getSubAppointmentProgress(): int
    {
        $total = $this->subAppointments->count();
        if ($total === 0) {
            return 0;
        }
        return (int) round(($this->getSubAppointmentCompletedCount() / $total) * 100);
    }

    public function shiftSubAppointments(\DateInterval $delta, bool $positive = true): void
    {
        foreach ($this->subAppointments as $sub) {
            if ($sub->getStart()) {
                $newStart = clone $sub->getStart();
                $positive ? $newStart->add($delta) : $newStart->sub($delta);
                $sub->setStart($newStart);
            }
            if ($sub->getEnd()) {
                $newEnd = clone $sub->getEnd();
                $positive ? $newEnd->add($delta) : $newEnd->sub($delta);
                $sub->setEnd($newEnd);
            }
        }
    }

    public function recalculateStatus(): void
    {
        $dimensionContent = $this->getDimensionContents()->first();
        if (!$dimensionContent instanceof AppointmentDimensionContent) {
            return;
        }

        $subs = $this->getSubAppointments();
        if ($subs->isEmpty()) {
            return;
        }

        $allCompleted = true;
        $allCancelled = true;
        $hasActive = false;
        $nonCancelledAllCompleted = true;
        $hasNonCancelled = false;

        foreach ($subs as $sub) {
            $status = $sub->getStatus();

            if ($status !== SubAppointment::STATUS_COMPLETED) {
                $allCompleted = false;
            }
            if ($status !== SubAppointment::STATUS_CANCELLED) {
                $allCancelled = false;
                $hasNonCancelled = true;
                if ($status !== SubAppointment::STATUS_COMPLETED) {
                    $nonCancelledAllCompleted = false;
                }
            }
            if (\in_array($status, [SubAppointment::STATUS_WAITING, SubAppointment::STATUS_IN_TREATMENT, SubAppointment::STATUS_PAUSED], true)) {
                $hasActive = true;
            }
        }

        if ($allCompleted) {
            $newStatus = 'completed';
        } elseif ($allCancelled) {
            $newStatus = 'cancelled';
        } elseif ($hasNonCancelled && $nonCancelledAllCompleted) {
            $newStatus = 'completed';
        } elseif ($hasActive) {
            $newStatus = 'arrived';
        } else {
            $newStatus = 'scheduled';
        }

        if ($newStatus !== $dimensionContent->getStatus()) {
            $dimensionContent->setStatus($newStatus);
        }
    }
}