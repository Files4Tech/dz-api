<?php

namespace App\Repository\Analytics;

use App\Entity\Account\User;
use App\Entity\Analytics\ApiCall;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ApiCall>
 */
class ApiCallRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApiCall::class);
    }

    public function countSince(\DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.calledAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * In SQL, because DQL has no function to group dates by day.
     *
     * @return array<string, array{calls: int, errors: int}> Indexed by day ("2026-12-11")
     */
    public function countByDayOfMember(User $user, \DateTimeImmutable $since): array
    {
        $rows = $this->getEntityManager()->getConnection()->fetchAllAssociative(
            "SELECT DATE_FORMAT(called_at, '%Y-%m-%d') AS call_date, COUNT(*) AS calls, SUM(status_code >= 400) AS errors
                FROM api_call
                WHERE member_id = :member AND called_at >= :since
                GROUP BY call_date",
            ['member' => $user->getId(), 'since' => $since],
            ['since' => Types::DATETIME_IMMUTABLE],
        );

        $counts = [];
        foreach ($rows as $row) {
            $counts[(string) $row['call_date']] = ['calls' => (int) $row['calls'], 'errors' => (int) $row['errors']];
        }

        return $counts;
    }

    /**
     * A call refused because of the client (401, 404, 429...) is not a failure of the service.
     *
     * @return array<string, array{success_rate: float, duration: int}> Indexed by service. Rate in percent, average duration in milliseconds
     */
    public function getStatisticsByService(\DateTimeImmutable $since): array
    {
        $rows = $this->createQueryBuilder('c')
            ->select('c.service', 'COUNT(c.id) AS calls', 'SUM(CASE WHEN c.statusCode >= 500 THEN 1 ELSE 0 END) AS failures', 'AVG(c.duration) AS duration')
            ->where('c.calledAt >= :since')
            ->andWhere('c.service IS NOT NULL')
            ->setParameter('since', $since)
            ->groupBy('c.service')
            ->getQuery()
            ->getArrayResult();

        $statistics = [];
        foreach ($rows as $row) {
            $statistics[(string) $row['service']] = [
                'success_rate' => 100 - (int) $row['failures'] / (int) $row['calls'] * 100,
                'duration' => (int) round((float) $row['duration']),
            ];
        }

        return $statistics;
    }
}
