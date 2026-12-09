<?php

namespace App\Repository\Newsletter;

use App\Entity\Newsletter\NewsletterSubscriber;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<NewsletterSubscriber>
 */
class NewsletterSubscriberRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NewsletterSubscriber::class);
    }

    public function findOneByEmail(string $email): ?NewsletterSubscriber
    {
        return $this->findOneBy(['email' => mb_strtolower(trim($email))]);
    }

    public function findOneByToken(string $token): ?NewsletterSubscriber
    {
        return $this->findOneBy(['token' => $token]);
    }

    /**
     * The subscribers who receive the newsletters, of one language or of all the languages.
     *
     * @return iterable<NewsletterSubscriber>
     */
    public function findActive(?string $locale = null): iterable
    {
        $queryBuilder = $this->createQueryBuilder('s')
            ->where('s.confirmedAt IS NOT NULL')
            ->andWhere('s.unsubscribedAt IS NULL')
            ->orderBy('s.id');
        if (null !== $locale) {
            $queryBuilder->andWhere('s.locale = :locale')->setParameter('locale', $locale);
        }

        return $queryBuilder->getQuery()->toIterable();
    }

    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.confirmedAt IS NOT NULL')
            ->andWhere('s.unsubscribedAt IS NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Deletes the subscriptions that were never confirmed: the address did not give its consent.
     */
    public function deleteUnconfirmedBefore(\DateTimeImmutable $before): int
    {
        return $this->createQueryBuilder('s')
            ->delete()
            ->where('s.confirmedAt IS NULL')
            ->andWhere('s.createdAt < :before')
            ->setParameter('before', $before)
            ->getQuery()
            ->execute();
    }
}
