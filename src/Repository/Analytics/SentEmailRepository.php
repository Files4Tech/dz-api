<?php

namespace App\Repository\Analytics;

use App\Entity\Analytics\SentEmail;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SentEmail>
 */
class SentEmailRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SentEmail::class);
    }

    public function countFailedSince(\DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.failed = true')
            ->andWhere('e.sentAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Deletes the copies of the emails sent to an address: the recipient rows of this address,
     * then the emails that have no recipient anymore.
     */
    public function deleteForAddress(string $email): void
    {
        $connection = $this->getEntityManager()->getConnection();
        $connection->executeStatement('DELETE FROM sent_email_recipient WHERE email = ?', [$email]);
        $connection->executeStatement('DELETE FROM sent_email WHERE NOT EXISTS (SELECT 1 FROM sent_email_recipient r WHERE r.sent_email_id = sent_email.id)');
    }
}
