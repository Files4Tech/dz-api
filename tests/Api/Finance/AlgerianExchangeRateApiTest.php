<?php

namespace App\Tests\Api\Finance;

use App\Entity\Finance\AlgerianExchangeRate;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class AlgerianExchangeRateApiTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $services = ApiServiceFactory::createDefaults();
        ApiTokenFactory::createOne(['service' => $services[ApiServices::EXCHANGE_RATES], 'plainToken' => 'dzapi_rates']);
        ApiTokenFactory::createOne(['service' => $services[ApiServices::COMMUNES], 'plainToken' => 'dzapi_communes']);
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_rates');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        foreach ([
            ['2026-12-10', 'USD', 1, '138.3322'],
            ['2026-12-10', 'JPY', 100, '85.7874'],
            ['2026-12-13', 'USD', 1, '138.6954'],
            ['2026-12-13', 'JPY', 100, '86.0367'],
        ] as [$date, $currency, $unit, $rate]) {
            $entityManager->persist(new AlgerianExchangeRate(new \DateTimeImmutable($date), $currency, $unit, $rate));
            // The rates of a day have the order of their creation.
            $entityManager->flush();
        }
    }

    public function testLatestRates(): void
    {
        $this->assertSame([
            ['date' => '2026-12-13', 'currency' => 'USD', 'unit' => 1, 'rate' => 138.6954],
            ['date' => '2026-12-13', 'currency' => 'JPY', 'unit' => 100, 'rate' => 86.0367],
        ], $this->getJson('/api/v1/exchange-rates'));
    }

    public function testRatesOfADayOrOfACurrency(): void
    {
        $this->assertSame([138.3322, 85.7874], array_column($this->getJson('/api/v1/exchange-rates/2026-12-10'), 'rate'));
        $this->assertSame(['2026-12-13', '2026-12-10'], array_column($this->getJson('/api/v1/exchange-rates?currency=usd'), 'date'));
        $this->assertSame([], $this->getJson('/api/v1/exchange-rates?currency=XXX'));
    }

    public function testDayWithoutRateIsNotFound(): void
    {
        foreach (['2026-12-11', '2026-13-45'] as $day) {
            $this->client->request('GET', '/api/v1/exchange-rates/'.$day);
            $this->assertResponseStatusCodeSame(404);
        }
    }

    public function testInvalidCurrencyIsRefused(): void
    {
        $this->client->request('GET', '/api/v1/exchange-rates?currency=euro');

        $this->assertResponseStatusCodeSame(400);
    }

    public function testTokenOfAnotherServiceIsRefused(): void
    {
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_communes');

        $this->client->request('GET', '/api/v1/exchange-rates');

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @return array<mixed>
     */
    private function getJson(string $url): array
    {
        $this->client->request('GET', $url);

        $this->assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
