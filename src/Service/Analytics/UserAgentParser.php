<?php

namespace App\Service\Analytics;

use App\Enum\Analytics\DeviceType;
use App\Enum\Analytics\VisitorType;

/**
 * Finds the type of visitor, the browser, the operating system and the device in a User-Agent header.
 *
 * The rules cover the common browsers only. The order of the rules matters: the
 * User-Agent of Edge also contains "Chrome", and the one of Chrome contains "Safari".
 */
final class UserAgentParser
{
    /** The text that a pattern matches is the name of the bot. The first pattern that matches wins. */
    private const BOTS = [
        [VisitorType::AiBot, '/GPTBot|ChatGPT-User|OAI-SearchBot|ClaudeBot|Claude-User|Claude-SearchBot|anthropic-ai|PerplexityBot|Perplexity-User|CCBot|Bytespider|meta-external\w+|Amazonbot|MistralAI-User|cohere-ai/i'],
        [VisitorType::SearchEngine, '/Googlebot(-\w+)?|Google-InspectionTool|bingbot|Yandex\w*Bot|DuckDuckBot|Baiduspider|Applebot|Slurp|Qwant\w+|PetalBot|SeznamBot|Sogou/i'],
        // "CUBOT" is a brand of phones.
        [VisitorType::Bot, '/[\w-]*(?:(?<!cu)bot|crawl|spider|curl|wget|python|scrapy|httpclient|http-client|okhttp|axios|node-fetch|guzzle|postman|headless|lighthouse|monitor|facebookexternalhit|whatsapp)[\w-]*/i'],
    ];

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

    /**
     * A bot that sends the User-Agent of a browser is seen as a human.
     */
    public function getVisitorType(?string $userAgent): VisitorType
    {
        // The browsers always send a User-Agent.
        return '' === (string) $userAgent ? VisitorType::Bot : ($this->findBot($userAgent)[0] ?? VisitorType::Human);
    }

    /**
     * For example "Googlebot" or "curl". Null for a human and for a bot without User-Agent.
     */
    public function getBotName(?string $userAgent): ?string
    {
        return $this->findBot($userAgent)[1] ?? null;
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
     * Null for a bot. An iPad is seen as a computer when its browser asks for the desktop
     * version of the sites, which is the default: the User-Agent is then the one of a Mac.
     */
    public function getDevice(?string $userAgent): ?DeviceType
    {
        $userAgent = (string) $userAgent;

        return match (true) {
            VisitorType::Human !== $this->getVisitorType($userAgent) => null,
            // An Android tablet does not send "Mobile".
            1 === preg_match('/iPad|Tablet(?! PC)|Android(?!.*Mobile)/', $userAgent) => DeviceType::Tablet,
            1 === preg_match('/Mobi|iPhone|iPod/', $userAgent) => DeviceType::Mobile,
            1 === preg_match('/Windows|Macintosh|Linux|CrOS/', $userAgent) => DeviceType::Desktop,
            default => null,
        };
    }

    /**
     * @return array{VisitorType, string}|null
     */
    private function findBot(?string $userAgent): ?array
    {
        foreach (self::BOTS as [$type, $pattern]) {
            if (1 === preg_match($pattern, (string) $userAgent, $matches)) {
                return [$type, substr($matches[0], 0, 100)];
            }
        }

        return null;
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
