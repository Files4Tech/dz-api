<?php

namespace App\Tests\Command\Territory;

use App\Entity\Territory\AlgerianCommune;
use App\Entity\Territory\AlgerianWilaya;
use App\Repository\Territory\AlgerianPostalCodeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ImportPostalCodesCommandTest extends KernelTestCase
{
    use ResetDatabase;

    public function testCommandCreatesThePostalCodesAndKeepsTheCorrections(): void
    {
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:territory:import-postal-codes'));
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $postalCodes = static::getContainer()->get(AlgerianPostalCodeRepository::class);
        $wilaya = (new AlgerianWilaya())->setCode('59')->setNameFr('Aflou')->setNameEn('Aflou')->setNameAr('أفلو');
        // The slug ends with the code of the wilaya when another commune has the same name.
        $commune = (new AlgerianCommune())->setCode('5901')->setSlug('aflou-59')->setNameFr('Aflou')->setNameEn('Aflou')->setNameAr('أفلو');
        $wilaya->addCommune($commune);
        $entityManager->persist($wilaya);
        $entityManager->persist($commune);
        $entityManager->flush();

        $command->execute([]);

        $command->assertCommandIsSuccessful();
        $this->assertSame(3162, $postalCodes->count());
        $postalCode = $postalCodes->findOneBy(['code' => '03001']);
        $this->assertContains('Aflou', $postalCode?->getPlaces() ?? []);
        $this->assertSame(['5901'], array_column($postalCode->getCommuneSummaries(), 'code'));

        $postalCode->setPlaces(['Corrected']);
        $entityManager->flush();
        $command->execute([]);

        $this->assertStringContainsString('0 postal codes created', $command->getDisplay());
        $entityManager->clear();
        $this->assertSame(['Corrected'], $postalCodes->findOneBy(['code' => '03001'])?->getPlaces());
    }

    public function testCommandNeedsTheCommunes(): void
    {
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:territory:import-postal-codes'));

        $this->assertSame(1, $command->execute([]));
    }
}
