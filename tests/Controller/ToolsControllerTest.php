<?php

namespace App\Tests\Controller;

use App\Service\Tools\WilayaMap;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;

final class ToolsControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        (new Filesystem())->remove(\dirname(static::getContainer()->get(WilayaMap::class)->getPath()));
    }

    public function testToolsPageListsTheMapOfTheWilayas(): void
    {
        $this->client->request('GET', '/fr/tools');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Outils');
        $this->assertSelectorExists('a[href="/fr/tools/wilaya-map"]');
        $this->assertSelectorExists('header a[aria-current="page"][href="/fr/tools"]');
    }

    public function testMapPageSaysWhenTheFileIsNotGenerated(): void
    {
        $this->client->request('GET', '/en/tools/wilaya-map');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.empty-state', 'The map is not available yet.');
        $this->assertSelectorNotExists('[data-wilaya-map]');

        $this->client->request('GET', '/en/tools/wilaya-map/algeria-wilayas.geojson');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testMapCanBeDownloadedWithoutAccount(): void
    {
        $map = static::getContainer()->get(WilayaMap::class);
        $map->save(
            ['type' => 'FeatureCollection', 'features' => [['type' => 'Feature', 'id' => '16', 'properties' => ['code' => '16'], 'geometry' => ['type' => 'Polygon', 'coordinates' => [[[3.0, 36.7], [3.1, 36.7], [3.1, 36.8], [3.0, 36.7]]]]]]],
            '© OpenStreetMap contributors',
            'ODbL 1.0',
            new \DateTimeImmutable('2026-12-01'),
        );

        $this->client->request('GET', '/ar/tools/wilaya-map');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-wilaya-map][data-url="/ar/tools/wilaya-map/algeria-wilayas.geojson"]');
        $this->assertSelectorTextContains('.details', 'OpenStreetMap');

        $this->client->request('GET', '/ar/tools/wilaya-map/algeria-wilayas.geojson');
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/geo+json');
        $this->assertStringContainsString('attachment; filename=algeria-wilayas.geojson', (string) $this->client->getResponse()->headers->get('Content-Disposition'));
    }
}
