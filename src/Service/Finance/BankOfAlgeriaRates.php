<?php

namespace App\Service\Finance;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Reads the official exchange rates on the site of the Bank of Algeria. The page has a table for
 * each of the last 5 days. Only the first table names the currencies: the rates of the others
 * are in the same order.
 *
 * A wrong rate is worse than no rate, so any surprise in the page is an error.
 */
final readonly class BankOfAlgeriaRates
{
    public const URL = 'https://www.bank-of-algeria.dz/taux-de-change-journalier/';

    /**
     * The site does not send the intermediate certificate of DigiCert, so that the system cannot
     * verify its certificate. This file holds the intermediate and the root certificates.
     */
    private const CA_FILE = __DIR__.'/../../../resources/finance/bank-of-algeria-ca.pem';

    /** The rate of the other currencies is the price of one unit. */
    private const UNITS = ['JPY' => 100];

    /** The bank writes SDR for the special drawing rights, whose ISO 4217 code is XDR. */
    private const ISO_CODES = ['SDR' => 'XDR'];

    public function __construct(
        private HttpClientInterface $httpClient,
    ) {
    }

    /**
     * @return array<string, array<string, array{unit: int, rate: string}>> day (Y-m-d) => currency => rate
     *
     * @throws \Throwable when the page cannot be read
     */
    public function fetch(): array
    {
        try {
            $html = $this->download();
        } catch (TransportExceptionInterface) {
            // The first call uses the certificates of the system: it works again when the bank fixes its site.
            $html = $this->download(['cafile' => self::CA_FILE]);
        }

        $days = [];
        $currencies = [];
        foreach (\Dom\HTMLDocument::createFromString($html, \LIBXML_NOERROR)->querySelectorAll('table') as $table) {
            $date = \DateTimeImmutable::createFromFormat('!d-m-Y', trim((string) $table->querySelector('th:last-child')?->textContent));
            if (false === $date) {
                continue;
            }

            $rates = [];
            foreach ($table->querySelectorAll('tbody tr') as $row) {
                $cells = [];
                foreach ($row->querySelectorAll('td') as $cell) {
                    $cells[] = trim((string) $cell->textContent);
                }
                if ([] !== $cells) {
                    $rates[] = $cells;
                }
            }

            if ([] === $currencies) {
                $currencies = array_map(static fn (array $cells): string => self::ISO_CODES[$cells[0]] ?? $cells[0], $rates);
                if (!\in_array('USD', $currencies, true) || !\in_array('EUR', $currencies, true) || $currencies !== array_unique($currencies)) {
                    throw new \UnexpectedValueException('The first table of the page does not name the currencies.');
                }
            }
            if (\count($rates) !== \count($currencies)) {
                throw new \UnexpectedValueException(\sprintf('The table of %s has %d rates instead of %d.', $date->format('Y-m-d'), \count($rates), \count($currencies)));
            }

            foreach ($currencies as $index => $currency) {
                $rate = end($rates[$index]);
                if (!preg_match('/^[A-Z]{3}$/', $currency) || !preg_match('/^\d{1,6}\.\d{1,4}$/', $rate) || (float) $rate <= 0) {
                    throw new \UnexpectedValueException(\sprintf('The rate "%s" of "%s" on %s is not valid.', $rate, $currency, $date->format('Y-m-d')));
                }
                $days[$date->format('Y-m-d')][$currency] = ['unit' => self::UNITS[$currency] ?? 1, 'rate' => $rate];
            }
        }

        if ([] === $days) {
            throw new \UnexpectedValueException('The page has no table of rates.');
        }
        ksort($days);

        return $days;
    }

    /**
     * @param array<string, string> $options
     */
    private function download(array $options = []): string
    {
        return $this->httpClient->request('GET', self::URL, $options + ['timeout' => 20, 'max_duration' => 60])->getContent();
    }
}
