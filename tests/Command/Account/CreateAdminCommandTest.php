<?php

namespace App\Tests\Command\Account;

use App\Entity\Account\User;
use App\Factory\Account\UserFactory;
use App\Repository\Account\UserRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class CreateAdminCommandTest extends KernelTestCase
{
    use ResetDatabase;

    private const PASSWORD = 'Tassili-Ahaggar-2026!';

    public function testAdministratorIsCreatedWithTheTypedPassword(): void
    {
        $command = $this->createCommand();
        $command->setInputs(['Amine', 'Benali', self::PASSWORD, self::PASSWORD]);

        $command->execute(['email' => 'admin@example.com']);

        $command->assertCommandIsSuccessful();
        $user = $this->findUser('admin@example.com');
        $this->assertContains('ROLE_ADMIN', $user->getRoles());
        $this->assertSame('Amine', $user->getFirstName());
        $this->assertTrue(static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user, self::PASSWORD));
    }

    public function testDifferentPasswordsCreateNothing(): void
    {
        $command = $this->createCommand();
        $command->setInputs([self::PASSWORD, 'Another-Password-2026!']);

        $this->assertSame(1, $command->execute(['email' => 'admin@example.com', '--first-name' => 'Amine', '--last-name' => 'Benali']));
        $this->assertNull(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'admin@example.com']));
    }

    public function testExistingMemberBecomesAnAdministratorAndKeepsThePassword(): void
    {
        UserFactory::createOne(['email' => 'user@example.com']);

        $command = $this->createCommand();
        $command->execute(['email' => 'user@example.com']);

        $command->assertCommandIsSuccessful();
        $user = $this->findUser('user@example.com');
        $this->assertContains('ROLE_ADMIN', $user->getRoles());
        $this->assertTrue(static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user, UserFactory::DEFAULT_PASSWORD));
    }

    private function createCommand(): CommandTester
    {
        return new CommandTester((new Application(self::bootKernel()))->find('app:account:create-admin'));
    }

    private function findUser(string $email): User
    {
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]);
        $this->assertInstanceOf(User::class, $user);

        return $user;
    }
}
