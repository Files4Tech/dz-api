<?php

namespace App\Repository\Calendar;

use App\Entity\Calendar\AlgerianSchoolHoliday;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AlgerianSchoolHoliday>
 */
class AlgerianSchoolHolidayRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AlgerianSchoolHoliday::class);
    }

    /**
     * @return list<AlgerianSchoolHoliday> the first of the year first
     */
    public function findBySchoolYear(string $schoolYear): array
    {
        return $this->findBy(['schoolYear' => $schoolYear], ['lastSchoolDay' => 'ASC']);
    }
}
