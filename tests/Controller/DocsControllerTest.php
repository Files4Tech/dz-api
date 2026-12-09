<?php

namespace App\Tests\Controller;

use App\Api\ApiServices;
use App\Factory\Account\UserFactory;
use App\Factory\Api\ApiServiceFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class DocsControllerTest extends WebTestCase
{
    use ResetDatabase;

    public function testDocumentationIndexListsTheServices(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/fr/docs');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.docs-services', 'Jours fériés');
        $this->assertSelectorExists('.docs-sidebar');
    }

    public function testHolidaysPageDocumentsTheEndpoint(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/ar/docs/holidays');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.endpoint', '/api/algerian-holidays/{year}');
        $this->assertSelectorExists('.docs-sidebar a[aria-current="page"][href="/ar/docs/holidays"]');
        $this->assertSelectorCount(4, '#example [role="tab"]');
    }

    public function testWilayasPageDocumentsTheEndpoints(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/en/docs/wilayas');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('#endpoints', '/api/algerian-wilayas/{code}');
        $this->assertSelectorExists('.docs-sidebar a[aria-current="page"][href="/en/docs/wilayas"]');
    }

    public function testAuthenticationPageExplainsTheTokens(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/fr/docs/authentication');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('#send-token', 'Authorization: Bearer');
        $this->assertSelectorExists('.docs-sidebar a[aria-current="page"][href="/fr/docs/authentication"]');
        $this->assertSelectorExists('#get-token a[href="/fr/account"]');
    }

    public function testInactiveServiceHasNoDocumentation(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults()[ApiServices::WILAYAS]->setActive(false);
        static::getContainer()->get(EntityManagerInterface::class)->flush();

        $client->request('GET', '/fr/docs/wilayas');
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', '/fr/docs');
        $this->assertSelectorNotExists('.docs-sidebar a[href="/fr/docs/wilayas"]');
    }

    public function testUnknownServiceIsNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/fr/docs/postal-codes');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testSiteLinksToTheDocumentationAndNotToApiPlatform(): void
    {
        $client = static::createClient();
        $client->request('GET', '/en');

        $this->assertSelectorExists('header a[href="/en/docs"]');
        $this->assertSelectorNotExists('a[href^="/api/docs"]');
    }

    public function testApiPlatformPagesAreNotPublic(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api');
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', '/api/docs.jsonopenapi');
        $this->assertResponseRedirects('/fr/login');
    }

    public function testAdministratorCanReadTheOpenApiSpecification(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());

        $client->request('GET', '/api/docs.jsonopenapi');

        $this->assertResponseIsSuccessful();
        $this->assertJson((string) $client->getResponse()->getContent());
    }
}
