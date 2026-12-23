<?php

namespace App\Tests\EventListener;

use App\Entity\Territory\AlgerianWilaya;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ApiCacheListenerTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        ApiTokenFactory::createOne(['service' => ApiServiceFactory::createDefaults()[ApiServices::WILAYAS], 'plainToken' => 'dzapi_wilayas']);
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_wilayas');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist((new AlgerianWilaya())->setCode('16')->setNameFr('Alger')->setNameEn('Algiers')->setNameAr('الجزائر'));
        $entityManager->flush();
    }

    public function testTheApiAnswers304WhenTheDataDidNotChange(): void
    {
        $etag = $this->getEtag();

        $this->client->request('GET', '/api/v1/wilayas', server: ['HTTP_IF_NONE_MATCH' => $etag]);

        $this->assertResponseStatusCodeSame(304);
        $this->assertSame('', (string) $this->client->getResponse()->getContent());
        // The call counts in the quota. Each request of the test starts with an empty limiter.
        $this->assertResponseHeaderSame('X-RateLimit-Remaining', '999');
    }

    public function testTheSuffixOfTheApacheCompressionIsIgnored(): void
    {
        $etag = str_replace('"', '', $this->getEtag());

        $this->client->request('GET', '/api/v1/wilayas', server: ['HTTP_IF_NONE_MATCH' => '"'.$etag.'-gzip"']);

        $this->assertResponseStatusCodeSame(304);
    }

    public function testAnotherEtagGetsTheData(): void
    {
        $this->client->request('GET', '/api/v1/wilayas', server: ['HTTP_IF_NONE_MATCH' => '"old"']);

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Alger', (string) $this->client->getResponse()->getContent());
    }

    private function getEtag(): string
    {
        $this->client->request('GET', '/api/v1/wilayas');
        $this->assertResponseIsSuccessful();
        $this->assertResponseHasHeader('ETag');
        $this->assertStringContainsString('private', (string) $this->client->getResponse()->headers->get('Cache-Control'));

        return (string) $this->client->getResponse()->getEtag();
    }
}
