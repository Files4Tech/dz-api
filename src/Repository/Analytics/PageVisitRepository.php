<?php

namespace App\Repository\Analytics;

use App\Entity\Analytics\PageVisit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PageVisit>
 */
class PageVisitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PageVisit::class);
    }

    public function countSince(\DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.visitedAt >= :since')
            ->andWhere('v.download = false')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countVisitorsSince(\DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(DISTINCT v.ipAddress)')
            ->where('v.visitedAt >= :since')
            ->andWhere('v.download = false')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<array{page: string, visits: int}>
     */
    public function findMostVisitedPagesSince(\DateTimeImmutable $since, int $limit): array
    {
        $rows = $this->createQueryBuilder('v')
            ->select('v.page AS page', 'COUNT(v.id) AS visits')
            ->where('v.visitedAt >= :since')
            ->andWhere('v.download = false')
            ->setParameter('since', $since)
            ->groupBy('v.page')
            ->orderBy('visits', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => ['page' => (string) $row['page'], 'visits' => (int) $row['visits']], $rows);
    }
}
