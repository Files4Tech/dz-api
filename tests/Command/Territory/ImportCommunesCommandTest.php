<?php

namespace App\Tests\Command\Territory;

use App\Entity\Territory\AlgerianCommune;
use App\Entity\Territory\AlgerianWilaya;
use App\Repository\Territory\AlgerianCommuneRepository;
use App\Repository\Territory\AlgerianDairaRepository;
use App\Repository\Territory\AlgerianWilayaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ImportCommunesCommandTest extends KernelTestCase
{
    use ResetDatabase;

    public function testCommandCreatesTheWilayasTheDairasAndTheCommunesOnlyOnce(): void
    {
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:territory:import-communes'));
        $file = \dirname(__DIR__, 2).'/fixtures/communes.csv';

        $command->execute(['file' => $file]);
        $command->assertCommandIsSuccessful();
        $command->execute(['file' => $file]);
        $command->assertCommandIsSuccessful();

        // The row without an Arabic name is skipped.
        $this->assertSame(4, static::getContainer()->get(AlgerianCommuneRepository::class)->count());
        $this->assertSame(4, static::getContainer()->get(AlgerianDairaRepository::class)->count());
        $centre = static::getContainer()->get(AlgerianCommuneRepository::class)->findOneBy(['nameFr' => 'Alger Centre']);
        $this->assertSame("Sidi M'hamed", $centre?->getDaira()?->getNameFr());
        $this->assertSame('سيدي امحمد', $centre->getDaira()->getNameAr());
        $this->assertSame('16', $centre->getDaira()->getWilaya()?->getCode());
        // The codes follow the French names in each wilaya: Bab El Oued, then Sidi M'hamed.
        $dairas = static::getContainer()->get(AlgerianDairaRepository::class);
        $this->assertSame('1602', $centre->getDaira()->getCode());
        $this->assertSame('sidi-m-hamed', $centre->getDaira()->getSlug());
        $this->assertSame('bab-el-oued', $dairas->findOneBy(['code' => '1601'])?->getSlug());
        $this->assertSame(['3101', '3102'], array_map(
            static fn ($daira): ?string => $daira->getCode(),
            $dairas->findBy(['nameFr' => ['Es Senia', 'Oran']], ['nameFr' => 'ASC']),
        ));
        // The communes have their own codes, in the same order.
        $this->assertSame('1601', $centre->getCode());
        $this->assertSame('alger-centre', $centre->getSlug());
        $this->assertSame('3102', static::getContainer()->get(AlgerianCommuneRepository::class)->findOneBy(['slug' => 'oran'])?->getCode());

        $wilayas = static::getContainer()->get(AlgerianWilayaRepository::class);
        $algiers = $wilayas->findOneBy(['code' => '16']);
        $this->assertInstanceOf(AlgerianWilaya::class, $algiers);
        $this->assertSame(['fr' => 'Alger', 'en' => 'Algiers', 'ar' => 'الجزائر'], $algiers->getNames());
        // No commune has the name of the wilaya: the administrator chooses the chef-lieu.
        $this->assertNull($algiers->getChefLieu());

        $oran = $wilayas->findOneBy(['code' => '31']);
        $this->assertSame('وهران', $oran?->getNameAr());
        $this->assertSame('Oran', $oran?->getChefLieu()?->getNameFr());
    }

    public function testCommandLinksTheCommunesCreatedBeforeTheDairas(): void
    {
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:territory:import-communes'));
        $file = \dirname(__DIR__, 2).'/fixtures/communes.csv';
        $command->execute(['file' => $file]);

        // A commune of the database without a daïra, as before the daïras existed.
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $communes = static::getContainer()->get(AlgerianCommuneRepository::class);
        $entityManager->createQuery(\sprintf('UPDATE %s c SET c.daira = NULL', AlgerianCommune::class))->execute();
        $entityManager->clear();

        $command->execute(['file' => $file]);
        $command->assertCommandIsSuccessful();

        $this->assertSame(0, $communes->count(['daira' => null]));
        $this->assertSame('Es Senia', $communes->findOneBy(['nameFr' => 'Es Senia'])?->getDaira()?->getNameFr());
    }

    public function testCommandRefusesAFileWithoutTheExpectedColumns(): void
    {
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:territory:import-communes'));
        $file = tempnam(sys_get_temp_dir(), 'communes');
        file_put_contents($file, "code,name\n16,Alger\n");

        $this->assertSame(1, $command->execute(['file' => $file]));
        $this->assertStringContainsString('wilaya_code', $command->getDisplay());
        unlink($file);
    }
}
