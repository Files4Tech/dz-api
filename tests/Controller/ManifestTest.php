<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ManifestTest extends WebTestCase
{
    public function testManifestShowsTheNameOfTheSite(): void
    {
        $client = static::createClient();
        $client->request('GET', '/manifest.webmanifest');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/manifest+json');
        $manifest = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertSame($_SERVER['MARQUE'], $manifest['name']);
        $this->assertSame('/images/icons/icon-192.png', $manifest['icons'][0]['src']);
    }
}
