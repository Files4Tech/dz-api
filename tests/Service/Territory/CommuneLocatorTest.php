<?php

namespace App\Tests\Service\Territory;

use App\Service\Territory\CommuneLocator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CommuneLocatorTest extends TestCase
{
    private CommuneLocator $locator;

    protected function setUp(): void
    {
        $this->locator = new CommuneLocator(\dirname(__DIR__, 3).'/resources/territory/communes-limits.tsv');
    }

    #[DataProvider('positions')]
    public function testCommuneOfAPosition(float $latitude, float $longitude, string $wilaya, string $slug): void
    {
        $this->assertSame(['wilaya' => $wilaya, 'slug' => $slug], $this->locator->locate($latitude, $longitude));
    }

    /**
     * @return iterable<string, array{float, float, string, string}>
     */
    public static function positions(): iterable
    {
        yield 'a negative longitude' => [35.6971, -0.6337, '31', 'oran'];
        yield 'the east' => [36.3650, 6.6147, '25', 'constantine'];
        yield 'the south' => [22.7850, 5.5228, '11', 'tamanrasset'];
        yield 'a wilaya of 2026' => [34.1130, 2.1020, '59', 'aflou'];
    }

    #[DataProvider('positionsOutsideAlgeria')]
    public function testPositionOutsideAlgeria(float $latitude, float $longitude): void
    {
        $this->assertNull($this->locator->locate($latitude, $longitude));
    }

    /**
     * @return iterable<string, array{float, float}>
     */
    public static function positionsOutsideAlgeria(): iterable
    {
        yield 'Tunis' => [36.8065, 10.1815];
        yield 'Oujda, inside the box of a wilaya' => [34.6814, -1.9086];
        yield 'at sea' => [37.5, 3.0];
        yield 'latitude and longitude swapped' => [3.0588, 36.7538];
    }

    public function testFileHasEachCommuneOnce(): void
    {
        $communes = array_map(implode(...), iterator_to_array($this->locator->communes(), false));

        $this->assertCount(1541, $communes);
        $this->assertCount(1541, array_unique($communes));
    }
}
