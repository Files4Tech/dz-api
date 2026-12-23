<?php

namespace App\Tests\Service\Finance;

use App\Service\Finance\BankOfAlgeriaRates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class BankOfAlgeriaRatesTest extends TestCase
{
    // The rows have no closing tag, as on the page of the bank.
    private const FIRST_DAY = '<table class=""> <thead> <tr><th></th><th>11-12-2026</th></tr></head><tbody><tr><td>USD</td><td>138.6954</td><tr><td>EUR</td><td>150.2002</td><tr><td>JPY</td><td>86.0367</td><tr><td>SDR</td><td>185.5156</td></tr></tbody></table>';
    private const OTHER_DAY = '<table class=""> <thead> <tr><th>10-12-2026</th></tr></head><tbody><tr><td>138.3322</td><tr><td>150.6161</td><tr><td>85.7874</td><tr><td>185.0851</td></tr></tbody></table>';

    public function testRatesOfEachDay(): void
    {
        $this->assertSame([
            '2026-12-10' => [
                'USD' => ['unit' => 1, 'rate' => '138.3322'],
                'EUR' => ['unit' => 1, 'rate' => '150.6161'],
                'JPY' => ['unit' => 100, 'rate' => '85.7874'],
                'XDR' => ['unit' => 1, 'rate' => '185.0851'],
            ],
            '2026-12-11' => [
                'USD' => ['unit' => 1, 'rate' => '138.6954'],
                'EUR' => ['unit' => 1, 'rate' => '150.2002'],
                'JPY' => ['unit' => 100, 'rate' => '86.0367'],
                'XDR' => ['unit' => 1, 'rate' => '185.5156'],
            ],
        ], $this->fetch(self::FIRST_DAY.self::OTHER_DAY));
    }

    public function testCertificateThatTheSystemCannotVerifyIsCheckedWithTheFileOfTheProject(): void
    {
        $response = new MockResponse(self::FIRST_DAY);
        $client = new MockHttpClient([new MockResponse('', ['error' => 'unable to get local issuer certificate']), $response]);

        $this->assertArrayHasKey('2026-12-11', (new BankOfAlgeriaRates($client))->fetch());
        $this->assertFileExists($response->getRequestOptions()['cafile']);
        $this->assertNotFalse($response->getRequestOptions()['verify_peer'] ?? null);
    }

    #[DataProvider('unexpectedPages')]
    public function testUnexpectedPageIsAnError(string $html): void
    {
        $this->expectException(\UnexpectedValueException::class);

        $this->fetch($html);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unexpectedPages(): iterable
    {
        yield 'no table' => ['<p>Maintenance</p>'];
        yield 'no names of currencies' => [self::OTHER_DAY];
        yield 'a missing rate' => [self::FIRST_DAY.str_replace('<tr><td>85.7874</td>', '', self::OTHER_DAY)];
        yield 'a text instead of a rate' => [str_replace('150.2002', 'N/A', self::FIRST_DAY)];
    }

    /**
     * @return array<string, array<string, array{unit: int, rate: string}>>
     */
    private function fetch(string $tables): array
    {
        return (new BankOfAlgeriaRates(new MockHttpClient(new MockResponse('<!DOCTYPE html><html><body>'.$tables.'</body></html>'))))->fetch();
    }
}
