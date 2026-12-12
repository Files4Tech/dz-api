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

    public function testDataSectionLinksToTheMapTools(): void
    {
        $client = static::createClient();
        $client->request('GET', '/fr');

        $this->assertSelectorExists('#donnees a[href="/fr/tools/geojson-maps"]');
        $this->assertSelectorExists('#donnees a[href="/fr/tools/svg-maps"]');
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
