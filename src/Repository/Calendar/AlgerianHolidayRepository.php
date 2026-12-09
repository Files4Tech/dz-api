<?php

namespace App\Repository\Calendar;

use App\Entity\Calendar\AlgerianHoliday;
use App\Enum\Calendar\HolidayType;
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
    public function findByYear(int $year, ?HolidayType $type = null): array
    {
        $queryBuilder = $this->createQueryBuilder('h')
            ->where('h.year = :year')
            ->setParameter('year', $year)
            ->orderBy('h.date', 'ASC')
            ->addOrderBy('h.code', 'ASC');

        if (null !== $type) {
            $queryBuilder->andWhere('h.type = :type')->setParameter('type', $type);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
