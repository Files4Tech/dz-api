<?php

namespace App\Service\Analytics;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Finds the country, the city and the Internet service provider of an IP address with
 * an external service, such as ipinfo.io. The URL of the service is the API_IP_URL
 * environment variable, where IP_VALUE stands for the address:
 *
 *     API_IP_URL="https://api.ipinfo.io/lite/IP_VALUE?token=..."
 *
 * Without API_IP_URL, nothing is looked up. The result of an address is cached for a week,
 * so that a visitor who opens 20 pages costs one call to the service. Private and
 * reserved addresses, such as 127.0.0.1, are never sent.
 */
final readonly class IpLocator
{
    private const PLACEHOLDER = 'IP_VALUE';
    private const CACHE_LIFETIME = 604800;
    private const TIMEOUT = 2.0;

    public function __construct(
        private HttpClientInterface $httpClient,
        private CacheInterface $cache,
        private LoggerInterface $logger,
        #[Autowire('%env(API_IP_URL)%')]
        private string $url,
    ) {
    }

    public function locate(?string $ip): IpLocation
    {
        if ('' === $this->url || null === $ip || false === filter_var($ip, \FILTER_VALIDATE_IP, \FILTER_FLAG_NO_PRIV_RANGE | \FILTER_FLAG_NO_RES_RANGE)) {
            return new IpLocation();
        }

        return $this->cache->get('ip_location_'.hash('sha256', $ip), function (ItemInterface $item) use ($ip): IpLocation {
            $item->expiresAfter(self::CACHE_LIFETIME);

            return $this->request($ip);
        });
    }

    private function request(string $ip): IpLocation
    {
        try {
            $data = $this->httpClient
                ->request('GET', str_replace(self::PLACEHOLDER, rawurlencode($ip), $this->url), ['timeout' => self::TIMEOUT])
                ->toArray();
        } catch (\Throwable $exception) {
            // The statistics must never break the site. An empty result is cached too,
            // so that a service that is down is not called again for each page.
            $this->logger->warning('The location of an IP address could not be found: {message}', ['message' => $exception->getMessage()]);

            return new IpLocation();
        }

        // The names of the fields of ipinfo.io (lite and full) and ip-api.com.
        $country = $this->first($data, ['country_code', 'countryCode', 'country']);

        return new IpLocation(
            country: null !== $country && 1 === preg_match('/^[A-Za-z]{2}$/', $country) ? strtoupper($country) : null,
            city: $this->first($data, ['city']),
            fai: $this->first($data, ['as_name', 'isp', 'org']),
        );
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $keys
     */
    private function first(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (\is_string($data[$key] ?? null) && '' !== trim($data[$key])) {
                return mb_substr(trim($data[$key]), 0, 255);
            }
        }

        return null;
    }
}
