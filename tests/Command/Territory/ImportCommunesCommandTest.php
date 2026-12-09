<?php

namespace App\Tests\Command\Territory;

use App\Entity\Territory\AlgerianWilaya;
use App\Repository\Territory\AlgerianCommuneRepository;
use App\Repository\Territory\AlgerianWilayaRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ImportCommunesCommandTest extends KernelTestCase
{
    use ResetDatabase;

    public function testCommandCreatesTheWilayasAndTheCommunesOnlyOnce(): void
    {
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:territory:import-communes'));
        $file = \dirname(__DIR__, 2).'/fixtures/communes.csv';

        $command->execute(['file' => $file]);
        $command->assertCommandIsSuccessful();
        $command->execute(['file' => $file]);
        $command->assertCommandIsSuccessful();

        // The row without an Arabic name is skipped.
        $this->assertSame(4, static::getContainer()->get(AlgerianCommuneRepository::class)->count());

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
