<?php

declare(strict_types=1);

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
        \DateTimeInterface $end,
        ?string $stage = null,
        array $excludeStatus = []
    ): array {
        $qb = $this->createQueryBuilder('a');
        $qb->leftJoin('a.dimensionContents', 'dc')
            ->addSelect('dc')
            ->leftJoin('dc.resource', 'r')
            ->addSelect('r');

        $qb->where('dc.locale = :locale')
            ->andWhere('dc.start >= :start')
            ->andWhere('dc.start < :end')
            ->setParameter('locale', $locale)
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        if ($stage !== null) {
            $qb->andWhere('dc.stage = :stage')
                ->setParameter('stage', $stage);
        }

        if (!empty($excludeStatus)) {
            $qb->andWhere('dc.status NOT IN (:excludeStatus) OR dc.status IS NULL')
                ->setParameter('excludeStatus', $excludeStatus);
        }

        $qb->orderBy('dc.start', 'ASC');

        return $qb->getQuery()->getResult();
    }

    public function findOneByUuid(string $uuid): ?Appointment
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.dimensionContents', 'dc')
            ->addSelect('dc')
            ->leftJoin('dc.resource', 'r')
            ->addSelect('r')
            ->where('a.uuid = :uuid')
            ->setParameter('uuid', $uuid)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function hasCollision(
        string $resourceId,
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $excludeUuid = null
    ): bool {
        // Only the current draft and live rows count. Version snapshots (version > 0)
        // keep old times and statuses and would block slots that are free again.
        $qb = $this->getEntityManager()->createQueryBuilder();
        $qb->select('count(dc.id)')
            ->from(AppointmentDimensionContent::class, 'dc')
            ->where('dc.resource = :resourceId')
            ->andWhere('dc.version = :currentVersion')
            ->andWhere('dc.stage IN (:stages)')
            ->andWhere('dc.start < :end')
            ->andWhere('dc.end > :start')
            ->andWhere('dc.status NOT IN (:excludedStatuses) OR dc.status IS NULL')
            ->setParameter('resourceId', $resourceId)
            ->setParameter('currentVersion', DimensionContentInterface::CURRENT_VERSION)
            ->setParameter('stages', [DimensionContentInterface::STAGE_DRAFT, DimensionContentInterface::STAGE_LIVE])
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('excludedStatuses', ['cancelled', 'deleted']);

        if ($excludeUuid) {
            $qb->leftJoin('dc.appointment', 'a')
                ->andWhere('a.uuid != :uuid')
                ->setParameter('uuid', $excludeUuid);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}