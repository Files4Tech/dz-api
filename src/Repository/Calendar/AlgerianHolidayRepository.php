<?php

namespace App\Repository\Calendar;

use App\Entity\Calendar\AlgerianHoliday;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<AlgerianHoliday>
 */
class AlgerianHolidayRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AlgerianHoliday::class);
    }

    /**
     * @return list<AlgerianHoliday>
     */
    public function findByYear(int $year): array
    {
        return $this->createQueryBuilder('h')
            ->where('h.year = :year')
            ->setParameter('year', $year)
            ->orderBy('h.date', SortDirection::Ascending)
            ->addOrderBy('h.code', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * The years that have at least one holiday, the oldest first.
     *
     * @return list<int>
     */
    public function findYears(): array
    {
        return array_map(intval(...), $this->createQueryBuilder('h')
            ->select('DISTINCT h.year')
            ->orderBy('h.year', SortDirection::Ascending)
            ->getQuery()
            ->getSingleColumnResult());
    }
}
