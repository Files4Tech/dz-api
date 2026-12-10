<?php

namespace App\Tests\Service\Analytics;

use App\Service\Analytics\UserAgentParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UserAgentParserTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function userAgents(): iterable
    {
        yield 'Chrome on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', 'Chrome', 'Windows'];
        yield 'Edge on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0', 'Edge', 'Windows'];
        yield 'Firefox on Linux' => ['Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0', 'Firefox', 'Linux'];
        yield 'Safari on iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1', 'Safari', 'iOS'];
        yield 'Samsung Internet on Android' => ['Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/26.0 Chrome/122.0.0.0 Mobile Safari/537.36', 'Samsung Internet', 'Android'];
    }

    #[DataProvider('userAgents')]
    public function testBrowserAndOperatingSystemAreFound(string $userAgent, string $browser, string $operatingSystem): void
    {
        $parser = new UserAgentParser();

        $this->assertSame($browser, $parser->getBrowser($userAgent));
        $this->assertSame($operatingSystem, $parser->getOperatingSystem($userAgent));
        $this->assertFalse($parser->isBot($userAgent));
    }

    public function testBotsAreRecognized(): void
    {
        $parser = new UserAgentParser();

        $this->assertTrue($parser->isBot('Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'));
        $this->assertTrue($parser->isBot('curl/8.5.0'));
        $this->assertTrue($parser->isBot(null));
    }
}
