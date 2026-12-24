<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Repository;

use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SubAppointmentRepository extends ServiceEntityRepository implements SubAppointmentCollisionRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SubAppointment::class);
    }

    /**
     * @return SubAppointment[]
     */
    public function findByAppointment(string $appointmentUuid): array
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.resource', 'r')
            ->addSelect('r')
            ->where('s.appointment = :uuid')
            ->setParameter('uuid', $appointmentUuid)
            ->orderBy('s.sortOrder', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function hasCollision(
        string $resourceId,
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?int $excludeId = null,
        ?string $appointmentUuid = null
    ): bool {
        $qb = $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.resource = :resourceId')
            ->andWhere('s.start < :end')
            ->andWhere('s.end > :start')
            ->andWhere('s.status != :cancelled')
            ->setParameter('resourceId', $resourceId)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('cancelled', SubAppointment::STATUS_CANCELLED);

        if ($excludeId) {
            $qb->andWhere('s.id != :excludeId')
                ->setParameter('excludeId', $excludeId);
        }

        if ($appointmentUuid) {
            $qb->leftJoin('s.appointment', 'a')
                ->andWhere('a.uuid = :appointmentUuid')
                ->setParameter('appointmentUuid', $appointmentUuid);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function hasGlobalCollision(
        string $resourceId,
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?int $excludeId = null
    ): bool {
        return $this->findGlobalCollision($resourceId, $start, $end, $excludeId) !== null;
    }

    /**
     * The first sub-appointment of any appointment that occupies the resource
     * in the given time range (cancelled ones do not count).
     */
    public function findGlobalCollision(
        string $resourceId,
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?int $excludeId = null
    ): ?SubAppointment {
        $qb = $this->createQueryBuilder('s')
            ->where('s.resource = :resourceId')
            ->andWhere('s.start < :end')
            ->andWhere('s.end > :start')
            ->andWhere('s.status != :cancelled')
            ->setParameter('resourceId', $resourceId)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('cancelled', SubAppointment::STATUS_CANCELLED);

        if ($excludeId) {
            $qb->andWhere('s.id != :excludeId')
                ->setParameter('excludeId', $excludeId);
        }

        return $qb->orderBy('s.start', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function getNextSortOrder(string $appointmentUuid): int
    {
        $result = $this->createQueryBuilder('s')
            ->select('MAX(s.sortOrder)')
            ->where('s.appointment = :uuid')
            ->setParameter('uuid', $appointmentUuid)
            ->getQuery()
            ->getSingleScalarResult();

        return ($result ?? -1) + 1;
    }

    /**
     * @param int[] $ids
     */
    public function reorder(string $appointmentUuid, array $ids): void
    {
        $em = $this->getEntityManager();
        $subs = $this->findByAppointment($appointmentUuid);

        $idMap = array_flip($ids);
        foreach ($subs as $sub) {
            if (isset($idMap[$sub->getId()])) {
                $sub->setSortOrder($idMap[$sub->getId()]);
            }
        }

        $em->flush();
    }
}