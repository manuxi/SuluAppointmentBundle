<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Entity;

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

    public function __construct(?string $uuid = null)
    {
        $this->uuid = $uuid ?: Uuid::v7()->toRfc4122();
        $this->initializeDimensionContents();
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
}
