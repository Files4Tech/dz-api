<?php

namespace App\Command\Finance;

use App\Entity\Finance\AlgerianExchangeRate;
use App\Repository\Finance\AlgerianExchangeRateRepository;
use App\Service\Finance\BankOfAlgeriaRates;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Run this command every day with cron. The page of the bank has the last 5 days, so that a
 * failure of some days loses no rate:
 *
 *     0 12,18 * * * cd ~/dz-api && php bin/console app:finance:fetch-exchange-rates
 */
#[AsCommand('app:finance:fetch-exchange-rates', 'Saves the latest official exchange rates of the Bank of Algeria')]
final readonly class FetchExchangeRatesCommand
{
    /** A larger change from one quotation to the next is an error of the page, not a real rate. */
    private const MAX_CHANGE = 0.2;

    /** Longer than a weekend followed by a holiday, when the bank gives no rate. */
    private const ALERT_AFTER_DAYS = 8;

    public function __construct(
        private BankOfAlgeriaRates $bank,
        private AlgerianExchangeRateRepository $repository,
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $latestDate = $this->repository->findLatestDate();
        try {
            $saved = $this->save($this->bank->fetch());
        } catch (\Throwable $exception) {
            // Nothing is saved: the API keeps the last rates. A critical error sends an email (see monolog.yaml).
            $late = null !== $latestDate && $latestDate < $this->clock->now()->modify(\sprintf('-%d days', self::ALERT_AFTER_DAYS));
            $this->logger->log($late ? 'critical' : 'error', 'The exchange rates of the Bank of Algeria cannot be read: {message}', ['message' => $exception->getMessage()]);
            $io->error('Nothing is saved. '.$exception->getMessage());

            return 1;
        }

        $io->success(\sprintf('%d rates saved. The latest day is %s.', $saved, $this->repository->findLatestDate()?->format('Y-m-d')));

        return 0;
    }

    /**
     * @param array<string, array<string, array{unit: int, rate: string}>> $days
     */
    private function save(array $days): int
    {
        // The bank can publish the rates of the next working day.
        $maxDay = $this->clock->now()->modify('+7 days')->format('Y-m-d');
        $previous = [];
        $latestDate = $this->repository->findLatestDate();
        // After a long stop of the command, the last rates are too old to be compared.
        if (null !== $latestDate && $latestDate > $this->clock->now()->modify('-60 days')) {
            foreach ($this->repository->findByDate($latestDate) as $rate) {
                $previous[$rate->getCurrency()] = $rate->getRate();
            }
        }

        $saved = 0;
        foreach ($days as $day => $rates) {
            if ($day > $maxDay) {
                throw new \UnexpectedValueException(\sprintf('The day %s is too far in the future.', $day));
            }
            $date = new \DateTimeImmutable($day);
            $existing = [];
            foreach ($this->repository->findByDate($date) as $rate) {
                $existing[$rate->getCurrency()] = $rate;
            }

            foreach ($rates as $currency => ['unit' => $unit, 'rate' => $value]) {
                $reference = $previous[$currency] ?? null;
                if (null !== $reference && abs((float) $value / $reference - 1) > self::MAX_CHANGE) {
                    throw new \UnexpectedValueException(\sprintf('The rate of %s on %s (%s) is too far from the one before (%s).', $currency, $day, $value, $reference));
                }
                $previous[$currency] = (float) $value;

                $rate = $existing[$currency] ?? null;
                if (null === $rate) {
                    $this->entityManager->persist(new AlgerianExchangeRate($date, $currency, $unit, $value));
                    ++$saved;
                } elseif ($rate->getRate() !== (float) $value) {
                    // The bank corrected its page.
                    $rate->setRate($value);
                    ++$saved;
                }
            }
        }
        $this->entityManager->flush();

        return $saved;
    }
}
