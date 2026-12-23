<?php

namespace App\Tests\Entity\Account;

use App\Entity\Account\User;
use App\Entity\Account\UserLogin;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class UserLoginTest extends KernelTestCase
{
    use ResetDatabase;

    public function testDeletingAUserDeletesItsLogins(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $user = (new User())
            ->setEmail('user@example.com')
            ->setPassword('hash')
            ->setFirstName('Amine')
            ->setLastName('Benali');
        $login = (new UserLogin())->setUser($user);
        $entityManager->persist($user);
        $entityManager->persist($login);
        $entityManager->flush();
        $loginId = $login->getId();

        // A DQL delete skips the ORM and runs the SQL statement, as a delete
        // in the database or in a tool like phpMyAdmin would.
        $entityManager->createQuery('DELETE FROM '.User::class.' u WHERE u.id = :id')
            ->setParameter('id', $user->getId())
            ->execute();
        $entityManager->clear();

        $this->assertNull($entityManager->find(UserLogin::class, $loginId));
    }
}
