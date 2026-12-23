<?php

namespace App\Repository\Territory;

use App\Entity\Territory\AlgerianWilaya;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AlgerianWilaya>
 */
class AlgerianWilayaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AlgerianWilaya::class);
    }
}
