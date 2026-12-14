<?php

namespace App\Tests\Controller;

use App\Factory\Account\UserFactory;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Factory\Docs\ChangelogVersionFactory;
use App\Service\Api\ApiServices;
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
        $this->assertSelectorTextContains('.endpoint', '/api/v1/algerian-holidays/{year}');
        $this->assertSelectorExists('.docs-sidebar a[aria-current="page"][href="/ar/docs/holidays"]');
        $this->assertSelectorCount(4, '#example [role="tab"]');
    }

    public function testWilayasPageDocumentsTheEndpoints(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/en/docs/wilayas');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('#endpoints', '/api/v1/wilayas/{code}');
        $this->assertSelectorExists('.docs-sidebar a[aria-current="page"][href="/en/docs/wilayas"]');
    }

    public function testDairasPageDocumentsTheEndpoints(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/fr/docs/dairas');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(5, '#endpoints .endpoint');
        $this->assertSelectorTextContains('#endpoints', '/api/v1/dairas/slug/{slug}');
        $this->assertSelectorTextContains('#endpoints', '/api/v1/dairas/{code}/communes');
        $this->assertSelectorExists('.docs-sidebar a[aria-current="page"][href="/fr/docs/dairas"]');
    }

    public function testCommunesPageDocumentsTheEndpoints(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/ar/docs/communes');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(5, '#endpoints .endpoint');
        $this->assertSelectorTextContains('#endpoints', '/api/v1/communes?daira={code}');
        $this->assertSelectorExists('.docs-sidebar a[aria-current="page"][href="/ar/docs/communes"]');
    }

    public function testLocatePageDocumentsTheEndpoint(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/fr/docs/locate');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('#endpoints', '/api/v1/locate?lat={lat}&lon={lon}');
        $this->assertSelectorCount(2, '#try fieldset input');
        $this->assertSelectorExists('.docs-sidebar a[aria-current="page"][href="/fr/docs/locate"]');
    }

    public function testPostalCodesPageDocumentsTheEndpoints(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/en/docs/postal-codes');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(4, '#endpoints .endpoint');
        $this->assertSelectorExists('#notes a[href="https://www.geonames.org"]');
        $this->assertSelectorExists('.docs-sidebar a[aria-current="page"][href="/en/docs/postal-codes"]');
    }

    public function testExchangeRatesPageDocumentsTheEndpoints(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/ar/docs/exchange-rates');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(3, '#endpoints .endpoint');
        $this->assertSelectorExists('.docs-sidebar a[aria-current="page"][href="/ar/docs/exchange-rates"]');
    }

    public function testSchoolHolidaysPageDocumentsTheEndpoints(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/ar/docs/school-holidays');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(2, '#endpoints .endpoint');
        $this->assertSelectorExists('.docs-sidebar a[aria-current="page"][href="/ar/docs/school-holidays"]');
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

        $client->request('GET', '/api/docs', server: ['HTTP_ACCEPT' => 'text/html']);
        $this->assertResponseRedirects('/fr/login');

        $client->loginUser(UserFactory::createOne());
        $client->request('GET', '/api/docs', server: ['HTTP_ACCEPT' => 'text/html']);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdministratorCanReadSwaggerUi(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());

        $client->request('GET', '/api/docs', server: ['HTTP_ACCEPT' => 'text/html']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('#swagger-ui');
    }

    public function testVisitorSeesNoTokenBox(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/fr/docs/holidays');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('.token-status-box');
    }

    public function testMemberWithoutTokenCanCreateOneFromTheDocumentation(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->loginUser(UserFactory::createOne());

        $client->request('GET', '/fr/docs/holidays');
        $this->assertSelectorTextContains('.token-status-box', "Vous n'avez pas encore de token");

        $client->submitForm('Créer un token');
        $this->assertResponseRedirects('/fr/account');
        $client->followRedirect();
        $this->assertSelectorExists('.token-new .token-value');
    }

    public function testMemberWithATokenIsSentToTheAccountPage(): void
    {
        $client = static::createClient();
        $services = ApiServiceFactory::createDefaults();
        $user = UserFactory::createOne();
        $token = ApiTokenFactory::createOne(['user' => $user, 'service' => $services[ApiServices::HOLIDAYS]]);
        $client->loginUser($user);

        $client->request('GET', '/fr/docs/holidays');

        $this->assertSelectorTextContains('.token-status-box', 'Vous avez un token pour cette API.');
        // The start of the token is not shown: a member could copy it instead of the token.
        $this->assertSelectorTextNotContains('.token-status-box', $token->getHint());
        $this->assertSelectorExists('.token-status-box a[href="/fr/account#tokens"]');
        $this->assertSelectorNotExists('.token-status-box form');
    }

    public function testMemberWithARevokedTokenCannotCreateAnother(): void
    {
        $client = static::createClient();
        $services = ApiServiceFactory::createDefaults();
        $user = UserFactory::createOne();
        ApiTokenFactory::new()->revoked()->create(['user' => $user, 'service' => $services[ApiServices::HOLIDAYS]]);
        $client->loginUser($user);

        $client->request('GET', '/fr/docs/holidays');

        $this->assertSelectorTextContains('.token-status-box', 'révoqué');
        $this->assertSelectorNotExists('.token-status-box form');
    }

    public function testMemberWhoDidNotConfirmTheAddressCannotCreateAToken(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->loginUser(UserFactory::new()->unverified()->create());

        $client->request('GET', '/fr/docs/holidays');

        $this->assertSelectorTextContains('.token-status-box', 'Confirmez votre adresse e-mail');
        $this->assertSelectorNotExists('.token-status-box form');
    }

    public function testAdministratorCanReadTheOpenApiSpecification(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());

        $client->request('GET', '/api/docs.jsonopenapi');

        $this->assertResponseIsSuccessful();
        $this->assertJson((string) $client->getResponse()->getContent());
    }

    public function testServicePageHasAFormToCallTheApi(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();
        $client->request('GET', '/fr/docs/dairas');

        $this->assertSelectorExists('#try form[data-try-it][hidden]');
        $this->assertSelectorCount(5, '#try [data-try-endpoint] option');
        $this->assertSelectorExists('script[src^="/js/api-try.js?v="]');
        $this->assertSelectorTextContains('script[type="application/ld+json"]', 'WebAPI');
    }

    public function testAdministratorSeesTheChangelogNewestVersionFirst(): void
    {
        $client = static::createClient();
        ChangelogVersionFactory::createOne(['version' => '1.9.0', 'releasedAt' => new \DateTimeImmutable('2026-12-20')]);
        ChangelogVersionFactory::createOne([
            'version' => '1.10.0',
            'releasedAt' => new \DateTimeImmutable('2026-12-21'),
            'changesFr' => "API : premier changement.\n\nAPI : second changement.",
            'changesAr' => '',
        ]);
        $client->loginUser(UserFactory::new()->admin()->create());

        $client->request('GET', '/ar/docs/changelog');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.docs-sidebar a[aria-current="page"][href="/ar/docs/changelog"]');
        $this->assertSelectorExists('.changelog > li:first-child[id="v1.10.0"] time[datetime="2026-12-21"]');
        $this->assertSelectorExists('.changelog > li:last-child[id="v1.9.0"]');
        // An empty Arabic text shows the French text, one change per line.
        $this->assertSelectorCount(2, '.changelog > li:first-child ul li');
        $this->assertSelectorTextContains('.changelog > li:first-child ul li', 'API : premier changement.');
    }

    public function testOnlyTheAdministratorsSeeTheChangelog(): void
    {
        $client = static::createClient();

        $client->request('GET', '/fr/docs');
        $this->assertSelectorNotExists('a[href="/fr/docs/changelog"]');
        $client->request('GET', '/fr/docs/changelog');
        $this->assertResponseRedirects('/fr/login');

        $client->loginUser(UserFactory::createOne());
        $client->request('GET', '/fr/docs');
        $this->assertSelectorNotExists('a[href="/fr/docs/changelog"]');
        $client->request('GET', '/fr/docs/changelog');
        $this->assertResponseStatusCodeSame(403);

        $client->loginUser(UserFactory::new()->admin()->create());
        $client->request('GET', '/fr/docs');
        $this->assertSelectorExists('.docs-sidebar a[href="/fr/docs/changelog"]');
        $this->assertSelectorExists('footer a[href="/fr/docs/changelog"]');
    }

    public function testOpenApiFileDescribesTheApi(): void
    {
        $client = static::createClient();
        $client->request('GET', '/fr/docs/openapi.json');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Disposition', 'attachment; filename=dz-api-openapi.json');
        $openApi = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertSame('http://localhost', $openApi['servers'][0]['url']);
        $this->assertSame('bearer', $openApi['components']['securitySchemes']['Bearer']['scheme']);
        $this->assertContains('wilaya', array_column($openApi['paths']['/api/v1/dairas']['get']['parameters'], 'name'));
        $this->assertNotEmpty($openApi['paths']['/api/v1/dairas']['get']['responses']);
    }
}
