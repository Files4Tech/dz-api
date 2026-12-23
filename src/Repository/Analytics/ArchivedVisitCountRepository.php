<?php

namespace App\Repository\Analytics;

use App\Entity\Analytics\ArchivedVisitCount;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ArchivedVisitCount>
 */
class ArchivedVisitCountRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ArchivedVisitCount::class);
    }

    /**
     * Adds deleted visits to the counter of a page, and creates the counter if it is missing.
     * The caller flushes.
     */
    public function add(string $globalPage, bool $download, int $count): void
    {
        $counter = $this->findOneBy(['globalPage' => $globalPage, 'download' => $download]);
        if (null === $counter) {
            $counter = new ArchivedVisitCount($globalPage, $download);
            $this->getEntityManager()->persist($counter);
        }
        $counter->add($count);
    }

    /** The deleted page visits of every page. */
    public function sumPageVisits(): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COALESCE(SUM(a.count), 0)')
            ->where('a.download = false')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** The deleted downloads of the files whose path starts with $prefix, for example "/tools/svg-maps/". */
    public function sumDownloadsUnder(string $prefix): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COALESCE(SUM(a.count), 0)')
            ->where('a.download = true')
            ->andWhere('a.globalPage LIKE :prefix')
            ->setParameter('prefix', addcslashes($prefix, '%_').'%')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
