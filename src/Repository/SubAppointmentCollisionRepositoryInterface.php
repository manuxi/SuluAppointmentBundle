<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Repository;

use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;

/**
 * The one collision rule for sub-appointments: a sub-appointment occupies its
 * resource from start to end unless it is cancelled.
 */
interface SubAppointmentCollisionRepositoryInterface
{
    /**
     * The first sub-appointment of any appointment that occupies the resource
     * in the given time range.
     */
    public function findGlobalCollision(
        string $resourceId,
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?int $excludeId = null
    ): ?SubAppointment;
}
