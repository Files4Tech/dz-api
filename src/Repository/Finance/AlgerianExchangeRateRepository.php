<?php

namespace App\Repository\Finance;

use App\Entity\Finance\AlgerianExchangeRate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<AlgerianExchangeRate>
 */
class AlgerianExchangeRateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AlgerianExchangeRate::class);
    }

    public function findLatestDate(): ?\DateTimeImmutable
    {
        $date = $this->createQueryBuilder('r')->select('MAX(r.date)')->getQuery()->getSingleScalarResult();

        return null === $date ? null : new \DateTimeImmutable($date);
    }

    /**
     * The rates of one day, in the order of the Bank of Algeria: the order of their creation.
     *
     * @return list<AlgerianExchangeRate>
     */
    public function findByDate(\DateTimeImmutable $date): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.date = :date')
            ->setParameter('date', $date, Types::DATE_IMMUTABLE)
            ->orderBy('r.id', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<AlgerianExchangeRate> the latest first
     */
    public function findByCurrency(string $currency): array
    {
        return $this->findBy(['currency' => $currency], ['date' => 'DESC']);
    }
}
