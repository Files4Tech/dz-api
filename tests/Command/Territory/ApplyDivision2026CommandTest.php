<?php

namespace App\Tests\Command\Territory;

use App\Entity\Territory\AlgerianCommune;
use App\Entity\Territory\AlgerianDaira;
use App\Entity\Territory\AlgerianWilaya;
use App\Repository\Territory\AlgerianCommuneRepository;
use App\Repository\Territory\AlgerianDairaRepository;
use App\Repository\Territory\AlgerianWilayaRepository;
use App\Service\Territory\Division2026;
use App\Service\Territory\TerritoryIdentifiers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ApplyDivision2026CommandTest extends KernelTestCase
{
    use ResetDatabase;

    private CommandTester $command;

    protected function setUp(): void
    {
        $this->command = new CommandTester((new Application(self::bootKernel()))->find('app:territory:apply-2026-division'));
    }

    public function testCommandCreatesTheWilayasAndMovesTheirTerritories(): void
    {
        $this->createDivisionOf2019();

        $this->command->execute([]);

        $this->command->assertCommandIsSuccessful();
        $this->entityManager()->clear();
        $wilayas = static::getContainer()->get(AlgerianWilayaRepository::class);
        $this->assertSame(21, $wilayas->count()); // The 10 divided wilayas and the 11 new ones.
        $aflou = $wilayas->findOneBy(['code' => '59']);
        $this->assertSame(['fr' => 'Aflou', 'en' => 'Aflou', 'ar' => 'أفلو'], $aflou?->getNames());
        $this->assertSame('Aflou', $aflou->getChefLieu()?->getNameFr());
        $this->assertSame(5, $aflou->getDairaCount());
        foreach (Division2026::WILAYAS as $code => $division) {
            $this->assertNotNull($wilayas->findOneBy(['code' => (string) $code])?->getChefLieu(), $division['nameFr']);
        }

        $dairas = static::getContainer()->get(AlgerianDairaRepository::class);
        $this->assertSame(['5901', '5902', '5903', '5904', '5905'], array_map(static fn (AlgerianDaira $daira): ?string => $daira->getCode(), $dairas->findBy(['wilaya' => $aflou], ['nameFr' => 'ASC'])));
        // The daïra of Sebdou stays in Tlemcen without El Aricha and El Gor.
        $communes = static::getContainer()->get(AlgerianCommuneRepository::class);
        $this->assertSame('1303', $communes->findOneBy(['slug' => 'sebdou'])?->getCode());
        $this->assertSame('13', $dairas->findOneBy(['slug' => 'sebdou'])?->getWilaya()?->getCode());
        foreach (['el-aricha', 'el-gor'] as $slug) {
            $commune = $communes->findOneBy(['slug' => $slug]);
            $this->assertSame('63', $commune?->getWilaya()?->getCode());
            $this->assertSame('el-aricha', $commune->getDaira()?->getSlug());
            $this->assertStringStartsWith('63', (string) $commune->getCode());
        }
        // The slug keeps its name, with the number of the new wilaya.
        $this->assertSame('68', $communes->findOneBy(['slug' => 'sidi-ameur-68'])?->getWilaya()?->getCode());

        // The figures of a divided wilaya are no longer right.
        $laghouat = $wilayas->findOneBy(['code' => '03']);
        $this->assertNull($laghouat?->getPopulation());
        $this->assertNull($laghouat?->getArea());
    }

    public function testCommandCanRunAgain(): void
    {
        $this->createDivisionOf2019();
        $this->command->execute([]);
        $laghouat = static::getContainer()->get(AlgerianWilayaRepository::class)->findOneBy(['code' => '03']);
        $laghouat?->setPopulation(400000);
        $this->entityManager()->flush();
        $this->entityManager()->clear();

        $this->command->execute([]);

        $this->command->assertCommandIsSuccessful();
        $this->assertStringContainsString('already has the 69 wilayas', $this->command->getDisplay());
        $this->assertSame(400000, static::getContainer()->get(AlgerianWilayaRepository::class)->findOneBy(['code' => '03'])?->getPopulation());
    }

    public function testCommandAcceptsCommunesWithoutCodeAndSlug(): void
    {
        $this->createDivisionOf2019();
        $this->entityManager()->createQuery(\sprintf('UPDATE %s c SET c.code = NULL, c.slug = NULL', AlgerianCommune::class))->execute();
        $this->entityManager()->clear();

        $this->command->execute([]);

        $this->command->assertCommandIsSuccessful();
        $this->entityManager()->clear();
        $gor = static::getContainer()->get(AlgerianCommuneRepository::class)->findOneBy(['nameFr' => 'El Gor']);
        $this->assertSame('63', $gor?->getWilaya()?->getCode());
        $this->assertSame('el-gor', $gor->getSlug());
        $this->assertStringStartsWith('63', (string) $gor->getCode());
        $this->assertSame('Aflou', static::getContainer()->get(AlgerianWilayaRepository::class)->findOneBy(['code' => '59'])?->getChefLieu()?->getNameFr());
    }

    public function testDryRunSavesNothing(): void
    {
        $this->createDivisionOf2019();

        $this->command->execute(['--dry-run' => true]);

        $this->command->assertCommandIsSuccessful();
        $this->entityManager()->clear();
        $this->assertSame(10, static::getContainer()->get(AlgerianWilayaRepository::class)->count());
        $this->assertSame('03', static::getContainer()->get(AlgerianDairaRepository::class)->findOneBy(['slug' => 'aflou'])?->getWilaya()?->getCode());
    }

    public function testCommandChangesNothingWhenADairaIsMissing(): void
    {
        $this->createDivisionOf2019();
        $daira = static::getContainer()->get(AlgerianDairaRepository::class)->findOneBy(['slug' => 'brida']);
        $this->entityManager()->remove($daira);
        $this->entityManager()->flush();

        $this->assertSame(1, $this->command->execute([]));

        $this->assertStringContainsString('Brida', $this->command->getDisplay());
        $this->entityManager()->clear();
        $this->assertSame(10, static::getContainer()->get(AlgerianWilayaRepository::class)->count());
    }

    public function testImportAsksForThisCommandFirst(): void
    {
        $this->createDivisionOf2019();
        $import = new CommandTester((new Application(self::$kernel))->find('app:territory:import-communes'));
        $file = (string) tempnam(sys_get_temp_dir(), 'communes');
        file_put_contents($file, "wilaya_code,wilaya_name_fr,wilaya_name_ar,daira_name_fr,daira_name_ar,commune_name_fr,commune_name_ar\n3,Laghouat,الأغواط,Aflou,أفلو,Aflou,أفلو\n13,Tlemcen,تلمسان,Sebdou,سبدو,El Gor,القور\n");

        $this->assertSame(1, $import->execute(['file' => $file]));
        $this->assertStringContainsString('app:territory:apply-2026-division', $import->getDisplay());

        $this->command->execute([]);
        $this->entityManager()->clear();
        $count = static::getContainer()->get(AlgerianCommuneRepository::class)->count();
        $import->execute(['file' => $file]);
        $import->assertCommandIsSuccessful();
        $this->assertSame($count, static::getContainer()->get(AlgerianCommuneRepository::class)->count());
        unlink($file);
    }

    /**
     * The divided wilayas, with one commune per daïra. The commune has the name of its daïra.
     */
    private function createDivisionOf2019(): void
    {
        $entityManager = $this->entityManager();
        $wilayas = [];
        $units = [];
        $add = function (string $code, string $dairaName, array $communeNames) use (&$wilayas, &$units, $entityManager): void {
            if (!isset($wilayas[$code])) {
                $wilayas[$code] = (new AlgerianWilaya())->setCode($code)->setNameFr('Wilaya '.$code)->setNameEn('Wilaya '.$code)->setNameAr('ولاية')->setArea(1000)->setPopulation(500000)->setPopulationYear(2008);
                $entityManager->persist($wilayas[$code]);
            }
            $daira = (new AlgerianDaira())->setNameFr($dairaName)->setNameEn($dairaName)->setNameAr('دائرة')->setWilaya($wilayas[$code]);
            $entityManager->persist($daira);
            $units[] = $daira;
            foreach ($communeNames as $name) {
                $commune = (new AlgerianCommune())->setNameFr($name)->setNameEn($name)->setNameAr('بلدية')->setDaira($daira);
                $entityManager->persist($commune);
                $units[] = $commune;
            }
        };
        foreach (Division2026::WILAYAS as $division) {
            foreach ($division['dairas'] as $name) {
                // The name of this commune is not the name of its daïra.
                $add($division['from'], $name, ['Bousaada' === $name ? 'Bou Saada' : $name]);
            }
        }
        $add('13', 'Sebdou', ['El Aricha', 'El Gor', 'Sebdou']);
        // Another commune has this name, in a wilaya with a smaller code.
        $add('03', 'Laghouat', ['Laghouat', 'Sidi Ameur']);

        static::getContainer()->get(TerritoryIdentifiers::class)->complete($units);
        $entityManager->flush();
        $entityManager->clear();
    }

    private function entityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }
}
