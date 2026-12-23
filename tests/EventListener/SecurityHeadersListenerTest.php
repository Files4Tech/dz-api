<?php

namespace App\Tests\EventListener;

use App\Factory\Account\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class SecurityHeadersListenerTest extends WebTestCase
{
    use ResetDatabase;

    public function testPagesSendAContentSecurityPolicy(): void
    {
        $client = static::createClient();
        $client->request('GET', '/en');

        $policy = (string) $client->getResponse()->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $policy);
        $this->assertStringContainsString("object-src 'none'", $policy);
        $this->assertStringContainsString("frame-ancestors 'self'", $policy);
        $this->assertResponseHeaderSame('Cross-Origin-Opener-Policy', 'same-origin');
    }

    public function testPagesHaveNoInlineEventHandler(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::createOne());

        // The policy blocks the inline handlers: the confirmations of this page use public/js/app.js.
        $crawler = $client->request('GET', '/en/account');

        $this->assertResponseIsSuccessful();
        $this->assertCount(0, $crawler->filter('[onsubmit], [onclick], [onchange], [onload]'));
    }

    public function testApiResponsesAreNotChanged(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/wilayas');

        $this->assertFalse($client->getResponse()->headers->has('Content-Security-Policy'));
    }
}
