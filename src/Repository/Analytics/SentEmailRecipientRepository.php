<?php

namespace App\Repository\Analytics;

use App\Entity\Analytics\SentEmailRecipient;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SentEmailRecipient>
 */
class SentEmailRecipientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SentEmailRecipient::class);
    }
}
