<?php

namespace App\Repository\Territory;

use App\Entity\Territory\AlgerianCommune;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<AlgerianCommune>
 */
class AlgerianCommuneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AlgerianCommune::class);
    }

    /**
     * The communes of the API, sorted by code, with their daïra and their wilaya in the same query.
     *
     * @return list<AlgerianCommune>
     */
    public function findForApi(?string $wilayaCode = null, ?string $dairaCode = null): array
    {
        $queryBuilder = $this->createQueryBuilder('c')
            ->addSelect('w', 'd')
            ->join('c.wilaya', 'w')
            ->leftJoin('c.daira', 'd')
            ->where('c.code IS NOT NULL')
            ->orderBy('c.code', SortDirection::Ascending);

        if (null !== $wilayaCode) {
            $queryBuilder->andWhere('w.code = :wilaya')->setParameter('wilaya', $wilayaCode);
        }
        if (null !== $dairaCode) {
            $queryBuilder->andWhere('d.code = :daira')->setParameter('daira', $dairaCode);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
