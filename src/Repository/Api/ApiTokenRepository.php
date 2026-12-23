<?php

namespace App\Repository\Api;

use App\Entity\Account\User;
use App\Entity\Api\ApiToken;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ApiToken>
 */
class ApiTokenRepository extends ServiceEntityRepository
{
    /**
     * lastUsedAt is saved at most once per interval, not on every API call.
     */
    private const LAST_USED_INTERVAL = '-1 minute';

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApiToken::class);
    }

    public function findOneByPlainToken(#[\SensitiveParameter] string $plainToken): ?ApiToken
    {
        return $this->createQueryBuilder('token')
            ->addSelect('owner', 'service')
            ->join('token.user', 'owner')
            ->join('token.service', 'service')
            ->where('token.tokenHash = :hash')
            ->setParameter('hash', ApiToken::hash($plainToken))
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return array<string, ApiToken> the tokens of the user, indexed by the slug of their service
     */
    public function findByUserIndexedByService(User $user): array
    {
        $tokens = [];
        foreach ($this->findBy(['user' => $user]) as $token) {
            $tokens[(string) $token->getService()->getSlug()] = $token;
        }

        return $tokens;
    }

    /**
     * An UPDATE query, so that the API call does not flush other changes.
     */
    public function markAsUsed(ApiToken $token, \DateTimeImmutable $now): void
    {
        $lastUsedAt = $token->getLastUsedAt();
        if (null !== $lastUsedAt && $lastUsedAt > $now->modify(self::LAST_USED_INTERVAL)) {
            return;
        }

        $this->createQueryBuilder('token')
            ->update()
            ->set('token.lastUsedAt', ':now')
            ->where('token.id = :id')
            ->setParameter('now', $now)
            ->setParameter('id', $token->getId())
            ->getQuery()
            ->execute();
    }
}
