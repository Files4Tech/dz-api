<?php

namespace App\Tests\Command\Api;

use App\Repository\Api\ApiServiceRepository;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Zenstruck\Foundry\Test\ResetDatabase;

final class SyncServicesCommandTest extends KernelTestCase
{
    use ResetDatabase;

    public function testCommandCreatesTheMissingServicesWithoutChangingTheOthers(): void
    {
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:api:sync-services'));
        $services = static::getContainer()->get(ApiServiceRepository::class);

        $command->execute([]);
        $command->assertCommandIsSuccessful();
        $this->assertSame(array_keys(ApiServices::ICONS), array_map(
            static fn ($service): ?string => $service->getSlug(),
            $services->findAllOrdered(),
        ));

        $services->findOneBy(['slug' => ApiServices::WILAYAS])?->setActive(false);
        static::getContainer()->get(EntityManagerInterface::class)->flush();

        $command->execute([]);
        $command->assertCommandIsSuccessful();
        $this->assertSame(\count(ApiServices::ICONS), $services->count());
        $this->assertFalse($services->findOneBy(['slug' => ApiServices::WILAYAS])?->isActive());
    }
}
