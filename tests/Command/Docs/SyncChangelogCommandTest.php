<?php

namespace App\Tests\Command\Docs;

use App\Repository\Docs\ChangelogVersionRepository;
use App\Service\Docs\ChangelogHistory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Zenstruck\Foundry\Test\ResetDatabase;

final class SyncChangelogCommandTest extends KernelTestCase
{
    use ResetDatabase;

    public function testCommandCreatesTheMissingVersionsWithoutChangingTheOthers(): void
    {
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:docs:sync-changelog'));
        $versions = static::getContainer()->get(ChangelogVersionRepository::class);

        $command->execute([]);
        $command->assertCommandIsSuccessful();
        $newestFirst = array_map(static fn ($version): ?string => $version->getVersion(), $versions->findNewestFirst());
        $this->assertSame(array_reverse(array_keys(ChangelogHistory::VERSIONS)), $newestFirst);
        $this->assertSame('1.0.0', end($newestFirst));
        $this->assertContains('API : nouveau service des daïras. Les communes indiquent leur daïra.', $versions->findOneBy(['version' => '1.1.0'])?->getChanges('fr'));

        $versions->findOneBy(['version' => '1.0.0'])?->setChangesFr('Texte corrigé.');
        static::getContainer()->get(EntityManagerInterface::class)->flush();

        $command->execute([]);
        $command->assertCommandIsSuccessful();
        $this->assertSame(\count(ChangelogHistory::VERSIONS), $versions->count());
        $this->assertSame(['Texte corrigé.'], $versions->findOneBy(['version' => '1.0.0'])?->getChanges('fr'));
    }
}
