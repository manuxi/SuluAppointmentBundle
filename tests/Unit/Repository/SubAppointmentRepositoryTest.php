<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use Manuxi\SuluAppointmentBundle\Repository\SubAppointmentRepository;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(SubAppointmentRepository::class)]
class SubAppointmentRepositoryTest extends TestCase
{
    private ?QueryBuilder $queryBuilder = null;
    private SubAppointmentRepository $repository;

    protected function setUp(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getClassMetadata')->willReturn(new ClassMetadata(SubAppointment::class));
        $em->method('createQueryBuilder')->willReturnCallback(function () use ($em): QueryBuilder {
            return $this->queryBuilder = new QueryBuilder($em);
        });
        // Stop before the database: the test inspects the built query.
        $em->method('createQuery')->willThrowException(new SubQueryBuiltSignal());

        $registry = $this->createMock(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($em);

        $this->repository = new SubAppointmentRepository($registry);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function collisionMethods(): iterable
    {
        yield 'hasGlobalCollision' => ['hasGlobalCollision'];
        yield 'findGlobalCollision' => ['findGlobalCollision'];
    }

    #[DataProvider('collisionMethods')]
    public function testBothCollisionMethodsUseTheSameRules(string $method): void
    {
        $start = new \DateTime('2026-12-23 10:00');
        $end = new \DateTime('2026-12-23 10:30');

        try {
            $this->repository->{$method}('res-1', $start, $end, 3);
            $this->fail('Expected the query to be built.');
        } catch (SubQueryBuiltSignal) {
        }

        $dql = $this->queryBuilder->getDQL();
        $this->assertStringStartsWith('SELECT s FROM', $dql);
        $this->assertStringContainsString('s.resource = :resourceId', $dql);
        $this->assertStringContainsString('s.start < :end', $dql);
        $this->assertStringContainsString('s.end > :start', $dql);
        $this->assertStringContainsString('s.status != :cancelled', $dql);
        $this->assertStringContainsString('s.id != :excludeId', $dql);
        $this->assertSame('res-1', $this->queryBuilder->getParameter('resourceId')->getValue());
        $this->assertSame($start, $this->queryBuilder->getParameter('start')->getValue());
        $this->assertSame($end, $this->queryBuilder->getParameter('end')->getValue());
        $this->assertSame('cancelled', $this->queryBuilder->getParameter('cancelled')->getValue());
        $this->assertSame(3, $this->queryBuilder->getParameter('excludeId')->getValue());
        $this->assertSame(1, $this->queryBuilder->getMaxResults());
    }
}

final class SubQueryBuiltSignal extends \RuntimeException
{
}
