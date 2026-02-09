<?php

namespace Manuxi\SuluAppointmentBundle\Repository;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Sulu\Content\Domain\Model\DimensionContentInterface;

class AppointmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Appointment::class);
    }

    public function findForCalendar(
        string $locale,
        \DateTimeInterface $start,
        \DateTimeInterface $end
    ): array {
        $qb = $this->createQueryBuilder('a');
        $qb->leftJoin('a.dimensionContents', 'dc')
            ->addSelect('dc')
            ->leftJoin('dc.resource', 'r')
            ->addSelect('r');

        $qb->where('dc.locale = :locale')
            ->andWhere('dc.start >= :start')
            ->andWhere('dc.end <= :end')
            // We prioritize LIVE content for the calendar view
            // If you want draft support, you'd check 'draft' stage 
            // but Calendar is usually "what is actually scheduled"
            ->andWhere('dc.stage = :stage')
            ->setParameter('locale', $locale)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('stage', DimensionContentInterface::STAGE_LIVE);

        return $qb->getQuery()->getResult();
    }

    public function findOneByUuid(string $uuid): ?Appointment
    {
        return $this->createQueryBuilder('a')
            ->where('a.uuid = :uuid')
            ->setParameter('uuid', $uuid)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function hasCollision(
        int $resourceId,
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $excludeUuid = null
    ): bool {
        // Collision check scans ALL dimension contents (safety first)
        // If a resource is booked in any language/state, it's blocked.
        // Or strictly strictly: usually physical constraints are global.

        $qb = $this->getEntityManager()->createQueryBuilder();
        $qb->select('count(dc.id)')
            ->from(AppointmentDimensionContent::class, 'dc')
            ->where('dc.resource = :resourceId')
            ->andWhere('dc.start < :end')
            ->andWhere('dc.end > :start')
            ->setParameter('resourceId', $resourceId)
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        if ($excludeUuid) {
            $qb->leftJoin('dc.appointment', 'a')
                ->andWhere('a.uuid != :uuid')
                ->setParameter('uuid', $excludeUuid);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
