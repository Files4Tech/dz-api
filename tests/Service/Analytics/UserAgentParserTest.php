<?php

namespace App\Tests\Service\Analytics;

use App\Enum\Analytics\DeviceType;
use App\Enum\Analytics\VisitorType;
use App\Service\Analytics\UserAgentParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UserAgentParserTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string, DeviceType}>
     */
    public static function userAgents(): iterable
    {
        yield 'Chrome on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', 'Chrome', 'Windows', DeviceType::Desktop];
        yield 'Edge on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0', 'Edge', 'Windows', DeviceType::Desktop];
        yield 'Firefox on Linux' => ['Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0', 'Firefox', 'Linux', DeviceType::Desktop];
        yield 'Safari on iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1', 'Safari', 'iOS', DeviceType::Mobile];
        yield 'Samsung Internet on Android' => ['Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/26.0 Chrome/122.0.0.0 Mobile Safari/537.36', 'Samsung Internet', 'Android', DeviceType::Mobile];
        yield 'Chrome on an Android tablet' => ['Mozilla/5.0 (Linux; Android 14; SM-X710) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', 'Chrome', 'Android', DeviceType::Tablet];
        yield 'Safari on iPad' => ['Mozilla/5.0 (iPad; CPU OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1', 'Safari', 'iOS', DeviceType::Tablet];
        yield 'Chrome on a CUBOT phone' => ['Mozilla/5.0 (Linux; Android 13; CUBOT P80) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36', 'Chrome', 'Android', DeviceType::Mobile];
    }

    #[DataProvider('userAgents')]
    public function testHumansAreRecognized(string $userAgent, string $browser, string $operatingSystem, DeviceType $device): void
    {
        $parser = new UserAgentParser();

        $this->assertSame($browser, $parser->getBrowser($userAgent));
        $this->assertSame($operatingSystem, $parser->getOperatingSystem($userAgent));
        $this->assertSame($device, $parser->getDevice($userAgent));
        $this->assertSame(VisitorType::Human, $parser->getVisitorType($userAgent));
        $this->assertNull($parser->getBotName($userAgent));
    }

    /**
     * @return iterable<string, array{string|null, VisitorType, string|null}>
     */
    public static function bots(): iterable
    {
        yield 'Google' => ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', VisitorType::SearchEngine, 'Googlebot'];
        yield 'Google on mobile' => ['Mozilla/5.0 (Linux; Android 6.0.1; Nexus 5X Build/MMB29P) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', VisitorType::SearchEngine, 'Googlebot'];
        yield 'OpenAI' => ['Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)', VisitorType::AiBot, 'GPTBot'];
        yield 'SEO tool' => ['Mozilla/5.0 (compatible; AhrefsBot/7.0; +http://ahrefs.com/robot/)', VisitorType::Bot, 'AhrefsBot'];
        yield 'script' => ['python-requests/2.32.3', VisitorType::Bot, 'python-requests'];
        yield 'curl' => ['curl/8.5.0', VisitorType::Bot, 'curl'];
        yield 'empty User-Agent' => ['', VisitorType::Bot, null];
        yield 'no User-Agent' => [null, VisitorType::Bot, null];
    }

    #[DataProvider('bots')]
    public function testBotsAreRecognized(?string $userAgent, VisitorType $type, ?string $name): void
    {
        $parser = new UserAgentParser();

        $this->assertSame($type, $parser->getVisitorType($userAgent));
        $this->assertSame($name, $parser->getBotName($userAgent));
        $this->assertNull($parser->getDevice($userAgent));
    }
}
