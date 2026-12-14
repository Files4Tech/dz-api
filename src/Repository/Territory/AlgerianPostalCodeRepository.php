<?php

namespace App\Repository\Territory;

use App\Entity\Territory\AlgerianPostalCode;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<AlgerianPostalCode>
 */
class AlgerianPostalCodeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AlgerianPostalCode::class);
    }

    /**
     * The postal codes of the API, sorted by code, with their communes in the same query.
     *
     * @return list<AlgerianPostalCode>
     */
    public function findForApi(?string $wilayaCode = null, ?string $communeCode = null): array
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->addSelect('c', 'w')
            ->leftJoin('p.communes', 'c')
            ->leftJoin('c.wilaya', 'w')
            ->orderBy('p.code', SortDirection::Ascending)
            ->addOrderBy('c.code', SortDirection::Ascending);

        // The filters have their own joins: a postal code of several communes keeps them all.
        if (null !== $wilayaCode) {
            $queryBuilder->join('p.communes', 'inWilaya')->join('inWilaya.wilaya', 'filterWilaya')
                ->andWhere('filterWilaya.code = :wilaya')->setParameter('wilaya', $wilayaCode);
        }
        if (null !== $communeCode) {
            $queryBuilder->join('p.communes', 'filterCommune')
                ->andWhere('filterCommune.code = :commune')->setParameter('commune', $communeCode);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
