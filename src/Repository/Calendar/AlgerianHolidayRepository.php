<?php

namespace App\Repository\Calendar;

use App\Entity\Calendar\AlgerianHoliday;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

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
            ->orderBy('h.date', 'ASC')
            ->addOrderBy('h.code', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
