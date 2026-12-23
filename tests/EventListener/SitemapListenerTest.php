<?php

namespace App\Tests\EventListener;

use App\Factory\Api\ApiServiceFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class SitemapListenerTest extends WebTestCase
{
    use ResetDatabase;

    public function testTheSitemapListsThePublicPagesInEachLanguage(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();

        $client->request('GET', '/sitemap.xml');
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('sitemap.pages.xml', (string) $client->getResponse()->getContent());

        $client->request('GET', '/sitemap.pages.xml');
        $this->assertResponseIsSuccessful();
        $content = (string) $client->getResponse()->getContent();
        foreach (['/fr/contact', '/en/docs/dairas', '/ar/tools/svg-maps', '/fr/tools/holidays-calendar', '/en/tools/interactive-map'] as $path) {
            $this->assertStringContainsString('<loc>http://localhost'.$path.'</loc>', $content);
        }
        $this->assertStringContainsString('hreflang="ar"', $content);
        $this->assertStringNotContainsString('/account', $content);
        // Only the administrators see the changelog.
        $this->assertStringNotContainsString('/docs/changelog', $content);
    }
}
