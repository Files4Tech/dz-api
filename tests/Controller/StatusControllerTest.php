<?php

namespace App\Tests\Controller;

use App\Entity\Analytics\ApiCall;
use App\Entity\Territory\AlgerianWilaya;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class StatusControllerTest extends WebTestCase
{
    use ResetDatabase;

    public function testAServiceWithoutDataIsDown(): void
    {
        $client = static::createClient();
        ApiServiceFactory::createDefaults();

        $client->request('GET', '/fr/status');

        $this->assertResponseStatusCodeSame(503);
        $this->assertSelectorTextContains('.status-summary.is-down', 'Au moins une API a un problème.');
        $this->assertSelectorCount(4, '.token-status.is-revoked');
    }

    public function testAServiceWithDataWorks(): void
    {
        $client = static::createClient();
        $services = ApiServiceFactory::createDefaults();
        $token = ApiTokenFactory::createOne(['service' => $services[ApiServices::WILAYAS]]);
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist((new AlgerianWilaya())->setCode('16')->setNameFr('Alger')->setNameEn('Algiers')->setNameAr('الجزائر'));
        foreach ([200, 404, 500, 200] as $statusCode) {
            $entityManager->persist((new ApiCall('GET', '/api/v1/wilayas', $statusCode, '203.0.113.7', new \DateTimeImmutable('-1 hour')))
                ->setToken($token)
                ->setDuration(40));
        }
        $entityManager->flush();

        $client->request('GET', '/fr/status');

        $this->assertSelectorCount(1, '.token-status.is-active');
        // Only the status 500 is a failure of the service.
        $this->assertSelectorTextContains('.docs-table', '75,0');
        $this->assertSelectorTextContains('.docs-table', '40 ms');
    }
}
