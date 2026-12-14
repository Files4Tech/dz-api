<?php

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ToolsControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testToolsPageListsTheTools(): void
    {
        $this->client->request('GET', '/fr/tools');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Outils');
        $this->assertSelectorExists('a[href="/fr/tools/geojson-maps"]');
        $this->assertSelectorExists('header a[aria-current="page"][href="/fr/tools"]');
    }

    #[DataProvider('provideCodePages')]
    public function testEveryFileOfTheCodePagesCanBeDownloaded(string $page, int $count): void
    {
        $links = $this->client->request('GET', '/ar/tools/'.$page)->filter('main a[download]')->extract(['href']);

        $this->assertResponseIsSuccessful();
        $this->assertCount($count, $links);
        foreach ($links as $link) {
            $this->client->request('GET', $link);
            $this->assertResponseIsSuccessful();
            $this->assertStringContainsString('attachment; filename='.basename($link), (string) $this->client->getResponse()->headers->get('Content-Disposition'));
        }
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function provideCodePages(): iterable
    {
        yield 'map of the communes' => ['communes-map', 2];
        yield 'interactive map' => ['interactive-map', 1];
        yield 'data for frameworks' => ['framework-data', 4];
        // The three components, the version without a library and the data.
        yield 'form components' => ['form-components', 5];
        yield 'wilaya finder' => ['wilaya-finder', 4];
    }

    public function testMapOfTheCommunesHasTheSameCommunesAsTheTerritoryFiles(): void
    {
        $directory = \dirname(__DIR__, 2).'/public/territory/';
        $map = json_decode((string) file_get_contents($directory.'algeria-communes-map.json'), true, flags: \JSON_THROW_ON_ERROR);
        $communes = json_decode((string) file_get_contents($directory.'algeria-communes.json'), true, flags: \JSON_THROW_ON_ERROR);

        $this->assertSame(array_column($communes, 'id'), array_column($map['communes'], 'id'));
        $this->assertSame(array_column($communes, 'daira_id'), array_column($map['communes'], 'daira'));
        $this->assertCount(69, $map['wilayas']);
    }

    #[DataProvider('provideFrameworks')]
    public function testFrameworkArchiveHasTheCodeAndTheData(string $framework, string $dataDirectory): void
    {
        $this->client->request('GET', '/fr/tools/framework-data/algeria-'.$framework.'.zip');
        $this->assertResponseIsSuccessful();

        $file = (string) tempnam(sys_get_temp_dir(), 'dzapi-test');
        file_put_contents($file, $this->client->getInternalResponse()->getContent());
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($file));
        $this->assertNotFalse($zip->locateName('algeria-'.$framework.'/README.md'));
        $communes = json_decode((string) $zip->getFromName('algeria-'.$framework.'/'.$dataDirectory.'/algeria-communes.json'), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertCount(1541, $communes);
        for ($i = 0; $i < $zip->numFiles; ++$i) {
            if (str_ends_with((string) $zip->getNameIndex($i), '.php')) {
                // Throws a ParseError when the syntax is not valid.
                token_get_all((string) $zip->getFromIndex($i), \TOKEN_PARSE);
            }
        }
        $zip->close();
        unlink($file);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideFrameworks(): iterable
    {
        yield 'Laravel' => ['laravel', 'database/data'];
        yield 'Symfony' => ['symfony', 'src/DataFixtures/data'];
        yield 'Django' => ['django', 'algeria/data'];
        yield 'Prisma' => ['prisma', 'prisma/data'];
    }

    public function testUnknownCodeFilesAreNotFound(): void
    {
        foreach (['communes-map/unknown.js', 'framework-data/algeria-rails.zip', 'form-components/unknown.js', 'wilaya-finder/unknown.php'] as $path) {
            $this->client->request('GET', '/fr/tools/'.$path);
            $this->assertResponseStatusCodeSame(404);
        }
    }

    public function testEveryFileOfTheTerritoryPageCanBeDownloaded(): void
    {
        $links = $this->client->request('GET', '/fr/tools/territory-data')->filter('.tool-downloads a[download]')->extract(['href']);

        $this->assertCount(8, $links);
        foreach ($links as $link) {
            $this->client->request('GET', $link);
            $this->assertResponseIsSuccessful();
            $this->assertStringContainsString('attachment; filename='.basename($link), (string) $this->client->getResponse()->headers->get('Content-Disposition'));
        }
    }

    public function testTerritoryPageShowsTheListsInTheLanguageOfThePage(): void
    {
        $crawler = $this->client->request('GET', '/ar/tools/territory-data');

        $this->assertResponseIsSuccessful();
        $this->assertCount(70, $crawler->filter('.tool-demo #wilaya option'));
        $this->assertSelectorTextContains('.tool-demo #wilaya', '16 - الجزائر');
        // The code to copy is shown as text.
        $this->assertSelectorTextContains('#lists-html_fr', '<select id="wilaya" name="wilaya">');
        $this->assertSelectorTextContains('#lists-js_fr', '"Alger Centre"');
        $this->assertSelectorExists('script[src*="communes-select-ar.js"]');
    }

    public function testUnknownTerritoryFileIsNotFound(): void
    {
        $this->client->request('GET', '/fr/tools/territory-data/unknown.csv');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testEveryGeojsonMapOfThePageCanBeDownloaded(): void
    {
        $links = $this->client->request('GET', '/ar/tools/geojson-maps')->filter('.svg-map a[download]')->extract(['href']);

        $this->assertCount(6, $links);
        foreach ($links as $link) {
            $this->client->request('GET', $link);
            $this->assertResponseIsSuccessful();
            $this->assertResponseHeaderSame('Content-Type', 'application/geo+json');
            $this->assertStringContainsString('attachment; filename='.basename($link), (string) $this->client->getResponse()->headers->get('Content-Disposition'));
        }
    }

    #[DataProvider('provideGeojsonMaps')]
    public function testGeojsonMapHasEveryTerritoryWithItsNames(string $name, int $count): void
    {
        $file = \dirname(__DIR__, 2).'/public/geojson/'.$name.'.geojson';
        $map = json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR);

        $this->assertSame('FeatureCollection', $map['type']);
        $this->assertCount($count, $map['features']);
        foreach ($map['features'] as $feature) {
            $this->assertSame(['fr', 'en', 'ar'], array_keys($feature['properties']['name']));
        }
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function provideGeojsonMaps(): iterable
    {
        yield 'country' => ['algeria-country', 1];
        yield 'wilayas' => ['algeria-wilayas', 69];
        yield 'light wilayas' => ['algeria-wilayas-light', 69];
        yield 'centers of the wilayas' => ['algeria-wilayas-centers', 69];
        yield 'dairas' => ['algeria-dairas', 549];
        yield 'communes' => ['algeria-communes', 1541];
    }

    public function testUnknownGeojsonMapIsNotFound(): void
    {
        $this->client->request('GET', '/fr/tools/geojson-maps/unknown.geojson');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testSvgMapCanBeDownloadedWithoutAccount(): void
    {
        $this->client->request('GET', '/fr/tools');
        $this->assertSelectorExists('a[href="/fr/tools/svg-maps"]');

        $this->client->request('GET', '/fr/tools/svg-maps');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.svg-map h2', 'Carte des 69 wilayas');
        $this->assertSelectorExists('a[href="https://opendatacommons.org/licenses/odbl/1-0/"]');

        $this->client->request('GET', '/fr/tools/svg-maps/algeria-wilayas.svg');
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('attachment; filename=algeria-wilayas.svg', (string) $this->client->getResponse()->headers->get('Content-Disposition'));
    }

    public function testEverySvgMapOfThePageCanBeDownloaded(): void
    {
        $links = $this->client->request('GET', '/ar/tools/svg-maps')->filter('.svg-map a[download]')->extract(['href']);

        $this->assertCount(3, $links);
        foreach ($links as $link) {
            $this->client->request('GET', $link);
            $this->assertResponseIsSuccessful();
            $this->assertResponseHeaderSame('Content-Type', 'image/svg+xml');
        }
    }

    public function testUnknownSvgMapIsNotFound(): void
    {
        $this->client->request('GET', '/fr/tools/svg-maps/unknown.svg');

        $this->assertResponseStatusCodeSame(404);
    }
}
