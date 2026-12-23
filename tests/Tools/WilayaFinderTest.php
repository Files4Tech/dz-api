<?php

namespace App\Tests\Tools;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The PHP file of the tool "Recognize a wilaya". It has no namespace: the developers copy it into their project.
 */
final class WilayaFinderTest extends TestCase
{
    private const DIRECTORY = __DIR__.'/../../resources/tools/wilaya-finder';

    public static function setUpBeforeClass(): void
    {
        require_once self::DIRECTORY.'/WilayaFinder.php';
    }

    #[DataProvider('provideNames')]
    public function testFindsTheCodeOfAName(string $name, ?string $code): void
    {
        $this->assertSame($code, \WilayaFinder::find($name));
    }

    /**
     * @return iterable<array{string, string|null}>
     */
    public static function provideNames(): iterable
    {
        yield ['Alger', '16'];
        yield ['ALGIERS', '16'];
        yield ['الجزائر', '16'];
        yield ['الجَزائِر العاصمة', '16'];
        yield ['16 - Alger', '16'];
        yield ['wilaya d\'Alger', '16'];
        yield ['Wilaya d’Alger', '16'];
        yield ['ولاية الجزائر', '16'];
        yield ['6', '06'];
        yield ['06', '06'];
        yield ['70', null];
        yield ['0', null];
        yield ['', null];
        yield ['Bejaia', '06'];
        yield ['béjaia', '06'];
        yield ['wilaya de bejaia', '06'];
        yield ['Constantin', '25'];
        yield ['El-Oued', '39'];
        yield ['oued', '39'];
        yield ['Oued Souf', '39'];
        yield ['M’sila', '28'];
        yield ['msila', '28'];
        yield ['Msilla', '28'];
        yield ['Ain Temouchent', '46'];
        yield ['aïn-témouchant', '46'];
        yield ['عين الدفلى', '44'];
        yield ['عين الدفلة', '44'];
        yield ['الاغواط', '03'];
        yield ['المدية', '26'];
        yield ['المديه', '26'];
        yield ['Tipasa', '42'];
        yield ['BBA', '34'];
        yield ['bordj bou arreridj', '34'];
        yield ['Bordj Badji Mokhtar', '50'];
        yield ['Paris', null];
        yield ['Mila', '43'];
        yield ['Bila', null];
        yield ['Blida', '09'];
        yield ['Saida', '20'];
        yield ['Tamanraset', '11'];
        yield ['Wahran', '31'];
        yield ['تڨرت', null];
        yield ['El Meniaa', '58'];
        yield ['Boussaada', '68'];
        yield ['قصر البخاري', '67'];
        yield ['El Abiodh Sidi Cheikh', '69'];
        yield ['El Bayadh', '32'];
        yield ['In Salah', '53'];
        yield ['Relizan', '48'];
        yield ['boumerdes', '35'];
        yield ['Setif', '19'];
        yield ['Maroc', null];
        yield ['Tiziouzou', '15'];
        yield ['Sidi-Bel-Abbes', '22'];
        yield ['Laghouat', '03'];
        yield ['Naama', '45'];
        yield ['Province of Oran', '31'];
    }

    public function testFindsEveryNameOfTheJsonFile(): void
    {
        $wilayas = json_decode((string) file_get_contents(self::DIRECTORY.'/algeria-wilaya-names.json'), true, flags: \JSON_THROW_ON_ERROR);

        $this->assertCount(69, $wilayas);
        foreach ($wilayas as $code => $names) {
            foreach ($names as $name) {
                // PHP turns the keys "10" to "69" into integers.
                $this->assertSame((string) $code, \WilayaFinder::find($name), $name);
            }
        }
    }
}
