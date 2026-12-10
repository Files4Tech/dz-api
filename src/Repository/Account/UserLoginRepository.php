<?php

namespace App\Repository\Account;

use App\Entity\Account\User;
use App\Entity\Account\UserLogin;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserLogin>
 */
class UserLoginRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserLogin::class);
    }

    public function findLastSuccessful(User $user): ?UserLogin
    {
        return $this->findOneBy(['user' => $user, 'successful' => true], ['loggedInAt' => 'DESC', 'id' => 'DESC']);
    }

    /**
     * The most recent attempts to log in to this account, successful or not.
     *
     * @return list<UserLogin>
     */
    public function findRecent(User $user, int $limit): array
    {
        return $this->findBy(['user' => $user], ['loggedInAt' => 'DESC', 'id' => 'DESC'], $limit);
    }
}
