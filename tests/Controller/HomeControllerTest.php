<?php

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomeControllerTest extends WebTestCase
{
    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function localeProvider(): iterable
    {
        yield 'No locale in the URL' => ['/', 'fr', 'ltr', 'Algérie'];
        yield 'French' => ['/fr', 'fr', 'ltr', 'Algérie'];
        yield 'English' => ['/en', 'en', 'ltr', 'Algeria'];
        yield 'Arabic' => ['/ar', 'ar', 'rtl', 'الجزائر'];
    }

    #[DataProvider('localeProvider')]
    public function testHomePageIsDisplayedInEachLocale(string $url, string $locale, string $direction, string $title): void
    {
        $client = static::createClient();
        $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists(\sprintf('html[lang="%s"][dir="%s"]', $locale, $direction));
        $this->assertSelectorTextContains('h1', $title);
        $this->assertSelectorExists('header.site-header');
        $this->assertSelectorExists('footer.site-footer');
    }

    public function testHomePageWithoutLocaleHasTheFrenchHomePageAsCanonicalUrl(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $this->assertSelectorExists('link[rel="canonical"][href$="/fr"]');
    }

    public function testMapOpensTheMapOfTheCommunes(): void
    {
        $client = static::createClient();
        $client->request('GET', '/en');

        $this->assertSelectorExists('#carte algeria-map[lang="en"][data-home-map="/en/tools/communes-map"]');
        $this->assertSelectorExists('#carte a[href="/en/tools/communes-map"]');
        $this->assertSelectorExists('script[src*="algeria-map.js"]');
    }

    public function testDataSectionLinksToTheMapTools(): void
    {
        $client = static::createClient();
        $client->request('GET', '/fr');

        $this->assertSelectorExists('#donnees a[href="/fr/tools/geojson-maps"]');
        $this->assertSelectorExists('#donnees a[href="/fr/tools/svg-maps"]');
    }

    public function testDatasetsAreInASliderThatCanBeStopped(): void
    {
        $client = static::createClient();
        $client->request('GET', '/en');

        $this->assertSelectorExists('script[src*="cards-slider.js"]');
        $this->assertSelectorExists('#donnees [data-cards-slider] .cards .card');
        $this->assertSelectorExists('#donnees [data-slider-previous][aria-label="Previous datasets"]');
        $this->assertSelectorExists('#donnees [data-slider-toggle][data-pause-label][data-play-label]');
        $this->assertSelectorExists('#donnees [data-slider-next][aria-label="Next datasets"]');
    }

    public function testLanguageSwitcherLinksToTheOtherLocales(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        $links = $crawler->filter('.lang-switcher a')->each(
            static fn ($link): array => [$link->attr('hreflang'), $link->attr('href')],
        );

        $this->assertSame([['fr', '/fr'], ['en', '/en'], ['ar', '/ar']], $links);
        $this->assertSelectorExists('.lang-switcher a[hreflang="ar"] img[src*="/flags/dz.svg"]');
    }
}
