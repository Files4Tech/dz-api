<?php

namespace App\Service\Analytics;

/**
 * Finds the browser and the operating system in a User-Agent header.
 *
 * The rules cover the common browsers only. The order of the rules matters: the
 * User-Agent of Edge also contains "Chrome", and the one of Chrome contains "Safari".
 */
final class UserAgentParser
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|curl|wget|python-requests|httpclient|headless|lighthouse|monitor/i';

    private const BROWSERS = [
        '/Edg(e|A|iOS)?\//' => 'Edge',
        '/OPR\/|Opera/' => 'Opera',
        '/SamsungBrowser\//' => 'Samsung Internet',
        '/YaBrowser\//' => 'Yandex',
        '/Firefox\/|FxiOS\//' => 'Firefox',
        '/Chrome\/|CriOS\//' => 'Chrome',
        '/Safari\//' => 'Safari',
    ];

    private const OPERATING_SYSTEMS = [
        '/Windows/' => 'Windows',
        '/Android/' => 'Android',
        '/iPhone|iPad|iPod/' => 'iOS',
        '/Mac OS X|Macintosh/' => 'macOS',
        '/CrOS/' => 'ChromeOS',
        '/Linux/' => 'Linux',
    ];

    public function isBot(?string $userAgent): bool
    {
        return null === $userAgent || '' === $userAgent || 1 === preg_match(self::BOT_PATTERN, $userAgent);
    }

    public function getBrowser(?string $userAgent): ?string
    {
        return $this->match(self::BROWSERS, $userAgent);
    }

    public function getOperatingSystem(?string $userAgent): ?string
    {
        return $this->match(self::OPERATING_SYSTEMS, $userAgent);
    }

    /**
     * @param array<string, string> $rules
     */
    private function match(array $rules, ?string $userAgent): ?string
    {
        foreach ($rules as $pattern => $name) {
            if (null !== $userAgent && 1 === preg_match($pattern, $userAgent)) {
                return $name;
            }
        }

        return null;
    }
}
