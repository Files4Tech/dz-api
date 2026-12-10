<?php

namespace App\Tests\Service\Analytics;

use App\Service\Analytics\IpLocator;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class IpLocatorTest extends TestCase
{
    private const URL = 'https://ip.example.com/IP_VALUE?token=secret';

    public function testLocationIsReadAndCachedForEachAddress(): void
    {
        $response = new JsonMockResponse(['ip' => '41.200.0.1', 'country_code' => 'dz', 'as_name' => 'Algerie Telecom']);
        $client = new MockHttpClient([$response]);
        $locator = new IpLocator($client, new ArrayAdapter(), new NullLogger(), self::URL);

        $location = $locator->locate('41.200.0.1');

        $this->assertSame('DZ', $location->country);
        $this->assertNull($location->city);
        $this->assertSame('Algerie Telecom', $location->fai);
        $this->assertSame('https://ip.example.com/41.200.0.1?token=secret', $response->getRequestUrl());

        // The second lookup uses the cache: the mock has no other response.
        $this->assertEquals($location, $locator->locate('41.200.0.1'));
        $this->assertSame(1, $client->getRequestsCount());
    }

    public function testFieldsOfOtherServicesAreRead(): void
    {
        $client = new MockHttpClient([new JsonMockResponse(['countryCode' => 'FR', 'city' => 'Paris', 'isp' => 'Orange'])]);
        $location = (new IpLocator($client, new ArrayAdapter(), new NullLogger(), self::URL))->locate('90.0.0.1');

        $this->assertSame(['FR', 'Paris', 'Orange'], [$location->country, $location->city, $location->fai]);
    }

    public function testPrivateAddressesAndMissingUrlAreNotSent(): void
    {
        $client = new MockHttpClient([]);

        $this->assertTrue((new IpLocator($client, new ArrayAdapter(), new NullLogger(), self::URL))->locate('127.0.0.1')->isEmpty());
        $this->assertTrue((new IpLocator($client, new ArrayAdapter(), new NullLogger(), self::URL))->locate('192.168.1.10')->isEmpty());
        $this->assertTrue((new IpLocator($client, new ArrayAdapter(), new NullLogger(), ''))->locate('41.200.0.1')->isEmpty());
        $this->assertSame(0, $client->getRequestsCount());
    }

    public function testErrorOfTheServiceGivesAnEmptyLocation(): void
    {
        $client = new MockHttpClient([new MockResponse('', ['http_code' => 500])]);

        $this->assertTrue((new IpLocator($client, new ArrayAdapter(), new NullLogger(), self::URL))->locate('41.200.0.1')->isEmpty());
    }
}
