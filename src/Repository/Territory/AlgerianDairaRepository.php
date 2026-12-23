<?php

namespace App\Repository\Territory;

use App\Entity\Territory\AlgerianDaira;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<AlgerianDaira>
 */
class AlgerianDairaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AlgerianDaira::class);
    }

    /**
     * The daïras of the API, sorted by code, with their wilaya and their communes in the
     * same query: the API counts the communes of each daïra.
     *
     * @return list<AlgerianDaira>
     */
    public function findForApi(?string $wilayaCode = null): array
    {
        $queryBuilder = $this->createQueryBuilder('d')
            ->addSelect('w', 'c')
            ->join('d.wilaya', 'w')
            ->leftJoin('d.communes', 'c')
            ->where('d.code IS NOT NULL')
            ->orderBy('d.code', SortDirection::Ascending);

        if (null !== $wilayaCode) {
            $queryBuilder->andWhere('w.code = :wilaya')->setParameter('wilaya', $wilayaCode);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
