<?php

namespace App\Tests\Command\Tools;

use App\Entity\Territory\AlgerianWilaya;
use App\Service\Tools\WilayaMap;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ImportWilayaMapCommandTest extends KernelTestCase
{
    use ResetDatabase;

    private CommandTester $command;

    protected function setUp(): void
    {
        $this->command = new CommandTester((new Application(self::bootKernel()))->find('app:tools:import-wilaya-map'));
        (new Filesystem())->remove(\dirname($this->wilayaMap()->getPath()));

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist((new AlgerianWilaya())->setCode('01')->setNameFr('Adrar')->setNameEn('Adrar')->setNameAr('أدرار'));
        $entityManager->persist((new AlgerianWilaya())->setCode('16')->setNameFr('Alger')->setNameEn('Algiers')->setNameAr('الجزائر'));
        $entityManager->persist((new AlgerianWilaya())->setCode('31')->setNameFr('Oran')->setNameEn('Oran')->setNameAr('وهران'));
        $entityManager->flush();
    }

    public function testCommandCreatesTheMapWithTheNamesOfTheWilayas(): void
    {
        $this->command->execute([
            'file' => \dirname(__DIR__, 2).'/fixtures/wilayas.geojson',
            '--source' => '© OpenStreetMap contributors',
            '--license' => 'ODbL 1.0',
        ]);

        $this->command->assertCommandIsSuccessful();
        $display = $this->command->getDisplay();
        $this->assertStringContainsString('Wilaya 59', $display);
        $this->assertStringContainsString('Sans code', $display);
        $this->assertStringContainsString('Wilayas without boundaries: 31.', $display);

        $map = json_decode((string) file_get_contents($this->wilayaMap()->getPath()), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertSame('FeatureCollection', $map['type']);
        $this->assertSame(['01', '16'], array_column($map['features'], 'id'));
        $this->assertSame(['code' => '16', 'name' => ['fr' => 'Alger', 'en' => 'Algiers', 'ar' => 'الجزائر']], $map['features'][1]['properties']);
        $this->assertSame([3.04123, 36.77123], $map['features'][1]['geometry']['coordinates'][0][0]);
        $this->assertSame('MultiPolygon', $map['features'][0]['geometry']['type']);

        $metadata = $this->wilayaMap()->getMetadata();
        $this->assertSame(2, $metadata['count'] ?? null);
        $this->assertSame('ODbL 1.0', $metadata['license'] ?? null);
    }

    public function testSourceAndLicenseAreRequired(): void
    {
        $this->command->execute(['file' => \dirname(__DIR__, 2).'/fixtures/wilayas.geojson']);

        $this->assertSame(1, $this->command->getStatusCode());
        $this->assertFalse($this->wilayaMap()->exists());
    }

    public function testFileWithoutKnownCodeIsRejected(): void
    {
        $this->command->execute([
            'file' => \dirname(__DIR__, 2).'/fixtures/wilayas.geojson',
            '--source' => 'Test',
            '--license' => 'Test',
            '--code-property' => 'name',
        ]);

        $this->assertSame(1, $this->command->getStatusCode());
        $this->assertStringContainsString('--code-property', $this->command->getDisplay());
    }

    private function wilayaMap(): WilayaMap
    {
        return static::getContainer()->get(WilayaMap::class);
    }
}
