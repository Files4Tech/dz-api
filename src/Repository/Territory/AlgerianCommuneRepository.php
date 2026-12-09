<?php

namespace App\Repository\Territory;

use App\Entity\Territory\AlgerianCommune;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AlgerianCommune>
 */
class AlgerianCommuneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AlgerianCommune::class);
    }
}
