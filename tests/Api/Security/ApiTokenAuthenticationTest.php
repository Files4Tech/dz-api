<?php

namespace App\Tests\Api\Security;

use App\Entity\Api\ApiService;
use App\Entity\Api\ApiToken;
use App\Factory\Account\UserFactory;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ApiTokenAuthenticationTest extends WebTestCase
{
    use ResetDatabase;

    private const URL = '/api/v1/wilayas';

    private KernelBrowser $client;

    /**
     * @var array<string, ApiService>
     */
    private array $services;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->services = ApiServiceFactory::createDefaults();
    }

    public function testCallWithoutTokenIsUnauthorized(): void
    {
        $this->client->request('GET', self::URL);

        $this->assertResponseStatusCodeSame(401);
        $this->assertResponseHeaderSame('Content-Type', 'application/problem+json');
        $this->assertResponseHeaderSame('WWW-Authenticate', 'Bearer realm="DZ API"');
        $this->assertStringContainsString('Authorization: Bearer', $this->getError()['detail']);
    }

    public function testUnknownTokenIsUnauthorized(): void
    {
        $this->callWith('dzapi_unknown');

        $this->assertResponseStatusCodeSame(401);
        $this->assertResponseHeaderSame('WWW-Authenticate', 'Bearer realm="DZ API", error="invalid_token"');
    }

    public function testRevokedTokenIsUnauthorized(): void
    {
        ApiTokenFactory::new()->revoked()->create(['service' => $this->services[ApiServices::WILAYAS], 'plainToken' => 'dzapi_revoked']);

        $this->callWith('dzapi_revoked');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testSuspendedTokenIsUnauthorized(): void
    {
        ApiTokenFactory::new()->suspended()->create(['service' => $this->services[ApiServices::WILAYAS], 'plainToken' => 'dzapi_suspended']);

        $this->callWith('dzapi_suspended');

        $this->assertResponseStatusCodeSame(401);
        $this->assertStringContainsString('suspended', (string) $this->client->getResponse()->getContent());
    }

    public function testTokenOfAMemberWhoDidNotConfirmTheAddressIsUnauthorized(): void
    {
        ApiTokenFactory::createOne([
            'user' => UserFactory::new()->unverified(),
            'service' => $this->services[ApiServices::WILAYAS],
            'plainToken' => 'dzapi_unverified',
        ]);

        $this->callWith('dzapi_unverified');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testTokenOfAnotherServiceIsForbidden(): void
    {
        ApiTokenFactory::createOne(['service' => $this->services[ApiServices::HOLIDAYS], 'plainToken' => 'dzapi_holidays']);

        $this->callWith('dzapi_holidays');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testTokenOfAnInactiveServiceIsForbidden(): void
    {
        ApiTokenFactory::createOne(['service' => $this->services[ApiServices::WILAYAS], 'plainToken' => 'dzapi_wilayas']);
        $this->services[ApiServices::WILAYAS]->setActive(false);
        static::getContainer()->get(EntityManagerInterface::class)->flush();

        $this->callWith('dzapi_wilayas');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testValidTokenGivesAccessAndCountsTheCall(): void
    {
        $token = ApiTokenFactory::createOne(['service' => $this->services[ApiServices::WILAYAS], 'plainToken' => 'dzapi_wilayas']);
        $this->assertNull($token->getLastUsedAt());

        $this->callWith('dzapi_wilayas');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('X-RateLimit-Limit', '1000');
        $this->assertResponseHeaderSame('X-RateLimit-Remaining', '999');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();
        $this->assertNotNull($entityManager->find(ApiToken::class, $token->getId())?->getLastUsedAt());
    }

    public function testCallsBeyondTheDailyQuotaAreRefused(): void
    {
        $token = ApiTokenFactory::createOne(['service' => $this->services[ApiServices::WILAYAS], 'plainToken' => 'dzapi_wilayas']);
        /** @var RateLimiterFactoryInterface $limiter */
        $limiter = static::getContainer()->get('limiter.api_token');
        $limiter->create((string) $token->getId())->consume(1000);

        $this->callWith('dzapi_wilayas');

        $this->assertResponseStatusCodeSame(429);
        $this->assertResponseHeaderSame('Content-Type', 'application/problem+json');
        $this->assertResponseHeaderSame('X-RateLimit-Remaining', '0');
        $this->assertResponseHasHeader('Retry-After');
    }

    private function callWith(string $token): void
    {
        $this->client->request('GET', self::URL, server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);
    }

    /**
     * @return array<string, mixed>
     */
    private function getError(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
