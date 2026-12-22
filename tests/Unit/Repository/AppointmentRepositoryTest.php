<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository
 */
class AppointmentRepositoryTest extends TestCase
{
    private ?QueryBuilder $queryBuilder = null;
    private AppointmentRepository $repository;

    protected function setUp(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getClassMetadata')->willReturn(new ClassMetadata(Appointment::class));
        $em->method('createQueryBuilder')->willReturnCallback(function () use ($em): QueryBuilder {
            return $this->queryBuilder = new QueryBuilder($em);
        });
        // Stop before the database: the test inspects the built query.
        $em->method('createQuery')->willThrowException(new QueryBuiltSignal());

        $registry = $this->createMock(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($em);

        $this->repository = new AppointmentRepository($registry);
    }

    public function testHasCollisionOnlyCountsCurrentDraftAndLiveRows(): void
    {
        $this->buildCollisionQuery();

        $dql = $this->queryBuilder->getDQL();
        $this->assertStringContainsString('dc.version = :currentVersion', $dql);
        $this->assertStringContainsString('dc.stage IN (:stages)', $dql);
        $this->assertSame(0, $this->parameter('currentVersion'));
        $this->assertSame(['draft', 'live'], $this->parameter('stages'));
    }

    public function testHasCollisionKeepsOverlapAndStatusRules(): void
    {
        $start = new \DateTime('2026-03-05 10:00');
        $end = new \DateTime('2026-03-05 11:00');
        $this->buildCollisionQuery($start, $end);

        $dql = $this->queryBuilder->getDQL();
        $this->assertStringContainsString('dc.resource = :resourceId', $dql);
        $this->assertStringContainsString('dc.start < :end', $dql);
        $this->assertStringContainsString('dc.end > :start', $dql);
        $this->assertStringContainsString('(dc.status NOT IN (:excludedStatuses) OR dc.status IS NULL)', $dql);
        $this->assertSame('res-1', $this->parameter('resourceId'));
        $this->assertSame($start, $this->parameter('start'));
        $this->assertSame($end, $this->parameter('end'));
        $this->assertSame(['cancelled', 'deleted'], $this->parameter('excludedStatuses'));
        $this->assertStringNotContainsString(':uuid', $dql);
    }

    public function testHasCollisionExcludesOwnAppointment(): void
    {
        $this->buildCollisionQuery(excludeUuid: 'uuid-1');

        $this->assertStringContainsString('a.uuid != :uuid', $this->queryBuilder->getDQL());
        $this->assertSame('uuid-1', $this->parameter('uuid'));
    }

    private function buildCollisionQuery(
        ?\DateTimeInterface $start = null,
        ?\DateTimeInterface $end = null,
        ?string $excludeUuid = null
    ): void {
        try {
            $this->repository->hasCollision(
                'res-1',
                $start ?? new \DateTime('2026-03-05 10:00'),
                $end ?? new \DateTime('2026-03-05 11:00'),
                $excludeUuid
            );
            $this->fail('Expected the query to be built.');
        } catch (QueryBuiltSignal) {
        }

        $this->assertNotNull($this->queryBuilder);
    }

    private function parameter(string $name): mixed
    {
        $parameter = $this->queryBuilder->getParameter($name);
        $this->assertNotNull($parameter, sprintf('Parameter "%s" is missing.', $name));

        return $parameter->getValue();
    }
}

final class QueryBuiltSignal extends \RuntimeException
{
}
