<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class RobotsTest extends WebTestCase
{
    public function testTheSitemapIsOnTheDomainOfTheSite(): void
    {
        $client = static::createClient();
        $client->request('GET', 'https://example.org/robots.txt');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'text/plain; charset=UTF-8');
        $content = (string) $client->getResponse()->getContent();
        $this->assertStringContainsString("Disallow: /admin\n", $content);
        $this->assertStringContainsString("Sitemap: https://example.org/sitemap.xml\n", $content);
    }
}
