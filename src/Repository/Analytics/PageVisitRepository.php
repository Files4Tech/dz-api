<?php

namespace App\Repository\Analytics;

use App\Entity\Analytics\PageVisit;
use App\Enum\Analytics\VisitorType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * The visits of the administrators (PageVisit::$admin) are left out of every count, except
 * countOnlineVisitorsSince(). The visits of the bots (PageVisit::$visitorType) are left out of
 * every count.
 *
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
            ->andWhere('v.admin = false')
            ->andWhere('v.visitorType = :human')
            ->setParameter('human', VisitorType::Human)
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
            ->andWhere('v.admin = false')
            ->andWhere('v.visitorType = :human')
            ->setParameter('human', VisitorType::Human)
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * The visitors of the footer counter "online", the administrators included.
     *
     * A visitor is an IP address with a browser (User-Agent): the devices of a home or an office
     * share one IP address, and each browser counts. In SQL, because DQL cannot count distinct
     * pairs of columns.
     */
    public function countOnlineVisitorsSince(\DateTimeImmutable $since): int
    {
        return (int) $this->getEntityManager()->getConnection()->fetchOne(
            "SELECT COUNT(DISTINCT ip_address, COALESCE(user_agent, ''))
                FROM page_visit
                WHERE visited_at >= :since AND download = 0 AND visitor_type = 'human'",
            ['since' => $since],
            ['since' => Types::DATETIME_IMMUTABLE],
        );
    }

    public function countBetween(\DateTimeImmutable $since, \DateTimeImmutable $until, bool $download = false): int
    {
        return (int) $this->createPeriodQueryBuilder($since, $until, $download)
            ->select('COUNT(v.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countVisitorsBetween(\DateTimeImmutable $since, \DateTimeImmutable $until): int
    {
        return (int) $this->createPeriodQueryBuilder($since, $until)
            ->select('COUNT(DISTINCT v.ipAddress)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * The most frequent values of a field.
     *
     * @param 'browser'|'country'|'globalPage'|'locale'|'operatingSystem'|'page'|'referrer' $field
     *
     * @return list<array{label: string|null, count: int}>
     */
    public function countByField(string $field, \DateTimeImmutable $since, \DateTimeImmutable $until, ?int $limit = null, bool $download = false): array
    {
        $rows = $this->createPeriodQueryBuilder($since, $until, $download)
            ->select('v.'.$field.' AS label', 'COUNT(v.id) AS visits')
            ->groupBy('v.'.$field)
            ->orderBy('visits', SortDirection::Descending)
            ->addOrderBy('label', SortDirection::Ascending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => ['label' => $row['label'], 'count' => (int) $row['visits']], $rows);
    }

    /**
     * In SQL, because DQL has no function to group dates by day or by month.
     *
     * @return array<string, array{visits: int, visitors: int}> Indexed by day ("2026-12-11") or by month ("2026-12")
     */
    public function countByDate(\DateTimeImmutable $since, \DateTimeImmutable $until, bool $byMonth): array
    {
        $format = $byMonth ? '%Y-%m' : '%Y-%m-%d';
        $rows = $this->getEntityManager()->getConnection()->fetchAllAssociative(
            "SELECT DATE_FORMAT(visited_at, '$format') AS visit_date, COUNT(*) AS visits, COUNT(DISTINCT ip_address) AS visitors
                FROM page_visit
                WHERE visited_at >= :since AND visited_at <= :until AND download = 0 AND admin = 0 AND visitor_type = 'human'
                GROUP BY visit_date",
            ['since' => $since, 'until' => $until],
            ['since' => Types::DATETIME_IMMUTABLE, 'until' => Types::DATETIME_IMMUTABLE],
        );

        $counts = [];
        foreach ($rows as $row) {
            $counts[(string) $row['visit_date']] = ['visits' => (int) $row['visits'], 'visitors' => (int) $row['visitors']];
        }

        return $counts;
    }

    /**
     * @return array<int, int> Number of visits, indexed by hour of the day (0 to 23)
     */
    public function countByHour(\DateTimeImmutable $since, \DateTimeImmutable $until): array
    {
        $rows = $this->getEntityManager()->getConnection()->fetchAllKeyValue(
            "SELECT HOUR(visited_at) AS visit_hour, COUNT(*) AS visits
                FROM page_visit
                WHERE visited_at >= :since AND visited_at <= :until AND download = 0 AND admin = 0 AND visitor_type = 'human'
                GROUP BY visit_hour",
            ['since' => $since, 'until' => $until],
            ['since' => Types::DATETIME_IMMUTABLE, 'until' => Types::DATETIME_IMMUTABLE],
        );

        return array_map(intval(...), $rows);
    }

    /** All the page visits in the database, without the downloads. */
    public function countPages(): int
    {
        return $this->count(['download' => false, 'admin' => false, 'visitorType' => VisitorType::Human]);
    }

    /** The downloads of the files whose path starts with $prefix, for example "/tools/svg-maps/". */
    public function countDownloadsUnder(string $prefix): int
    {
        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.download = true')
            ->andWhere('v.admin = false')
            ->andWhere('v.visitorType = :human')
            ->setParameter('human', VisitorType::Human)
            ->andWhere('v.globalPage LIKE :prefix')
            ->setParameter('prefix', addcslashes($prefix, '%_').'%')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * The visits before a date, grouped by page, for the counters that the purge keeps.
     *
     * @return list<array{globalPage: string, download: bool, visits: int}>
     */
    public function countByGlobalPageBefore(\DateTimeImmutable $before): array
    {
        $rows = $this->createQueryBuilder('v')
            ->select('v.globalPage, v.download, COUNT(v.id) AS visits')
            ->where('v.visitedAt < :before')
            ->andWhere('v.admin = false')
            ->andWhere('v.visitorType = :human')
            ->setParameter('human', VisitorType::Human)
            ->setParameter('before', $before)
            ->groupBy('v.globalPage, v.download')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'globalPage' => (string) $row['globalPage'],
            'download' => (bool) $row['download'],
            'visits' => (int) $row['visits'],
        ], $rows);
    }

    private function createPeriodQueryBuilder(\DateTimeImmutable $since, \DateTimeImmutable $until, bool $download = false): QueryBuilder
    {
        return $this->createQueryBuilder('v')
            ->where('v.visitedAt >= :since')
            ->andWhere('v.visitedAt <= :until')
            ->andWhere('v.download = :download')
            ->andWhere('v.admin = false')
            ->andWhere('v.visitorType = :human')
            ->setParameter('human', VisitorType::Human)
            ->setParameter('since', $since)
            ->setParameter('until', $until)
            ->setParameter('download', $download);
    }
}
