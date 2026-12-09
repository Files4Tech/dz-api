<?php

namespace App\Tests\EventListener;

use App\Api\ApiServices;
use App\Entity\Analytics\ApiCall;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Repository\Analytics\ApiCallRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ApiCallListenerTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testCallWithATokenIsRecordedWithItsServiceAndMember(): void
    {
        $token = ApiTokenFactory::createOne(['service' => ApiServiceFactory::createDefaults()[ApiServices::WILAYAS], 'plainToken' => 'dzapi_test']);

        $this->client->request('GET', '/api/algerian-wilayas?x=1', server: ['HTTP_AUTHORIZATION' => 'Bearer dzapi_test']);

        $call = $this->findCall();
        $this->assertSame('GET', $call->getMethod());
        $this->assertSame('/api/algerian-wilayas?x=1', $call->getPath());
        $this->assertSame(200, $call->getStatusCode());
        $this->assertSame(ApiServices::WILAYAS, $call->getService());
        $this->assertSame($token->getId(), $call->getToken()?->getId());
        $this->assertSame($token->getUser()->getId(), $call->getMember()?->getId());
        $this->assertNotNull($call->getDuration());
    }

    public function testRefusedCallIsRecordedToo(): void
    {
        $this->client->request('GET', '/api/algerian-wilayas');

        $call = $this->findCall();
        $this->assertSame(401, $call->getStatusCode());
        $this->assertNull($call->getToken());
        $this->assertNull($call->getService());
    }

    public function testPagesOfTheSiteAreNotApiCalls(): void
    {
        $this->client->request('GET', '/fr');

        $this->assertSame(0, static::getContainer()->get(ApiCallRepository::class)->count());
    }

    private function findCall(): ApiCall
    {
        $calls = static::getContainer()->get(ApiCallRepository::class)->findAll();
        $this->assertCount(1, $calls);

        return $calls[0];
    }
}
