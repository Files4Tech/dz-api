<?php

namespace App\Tests\Command\Account;

use App\Factory\Account\UserFactory;
use App\Repository\Account\UserRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Zenstruck\Foundry\Test\ResetDatabase;

final class DisableTwoFactorCommandTest extends KernelTestCase
{
    use ResetDatabase;

    public function testCommandTurnsOffTheTwoFactorAuthenticationOfAnAccount(): void
    {
        UserFactory::new()->admin()->withTwoFactor()->create(['email' => 'admin@example.com']);
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:account:disable-two-factor'));

        $command->execute(['email' => 'admin@example.com']);

        $command->assertCommandIsSuccessful();
        static::getContainer()->get('doctrine')->getManager()->clear();
        $this->assertFalse(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'admin@example.com'])?->isTotpAuthenticationEnabled());
        $this->assertSame(1, $command->execute(['email' => 'unknown@example.com']));
    }
}
