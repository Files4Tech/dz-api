<?php

namespace App\Tests\Command\Analytics;

use App\Entity\Account\UserLogin;
use App\Entity\Analytics\ApiCall;
use App\Entity\Analytics\PageVisit;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Console\Tester\CommandTester;
use Zenstruck\Foundry\Test\ResetDatabase;

final class PurgeTracesCommandTest extends KernelTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabase;

    public function testTracesOlderThanTheLimitAreDeleted(): void
    {
        self::mockTime('2026-12-09 12:00');
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:analytics:purge-traces'));
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        foreach (['2026-12-01', '2025-01-01'] as $date) {
            $at = new \DateTimeImmutable($date);
            $entityManager->persist(new PageVisit('/fr', '127.0.0.1', $at));
            $entityManager->persist(new ApiCall('GET', '/api/algerian-wilayas', 200, '127.0.0.1', $at));
            $entityManager->persist((new UserLogin())->setLoggedInAt($at)->setIdentifier('user@example.com'));
        }
        $entityManager->flush();

        $command->execute(['--days' => 30]);

        $command->assertCommandIsSuccessful();
        foreach ([PageVisit::class, ApiCall::class, UserLogin::class] as $class) {
            $this->assertSame(1, $entityManager->getRepository($class)->count(), $class);
        }
    }
}
