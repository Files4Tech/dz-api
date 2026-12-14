<?php

namespace App\Tests\Command\Finance;

use App\Command\Finance\FetchExchangeRatesCommand;
use App\Entity\Finance\AlgerianExchangeRate;
use App\Repository\Finance\AlgerianExchangeRateRepository;
use App\Service\Finance\BankOfAlgeriaRates;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Zenstruck\Foundry\Test\ResetDatabase;

final class FetchExchangeRatesCommandTest extends KernelTestCase
{
    use ResetDatabase;

    private AlgerianExchangeRateRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->repository = static::getContainer()->get(AlgerianExchangeRateRepository::class);
    }

    public function testRatesAreSavedOnceAndCorrected(): void
    {
        $this->assertSame(0, $this->fetchRates($this->page('13-12-2026', '138.6954', '150.2002')));
        $this->assertSame(0, $this->fetchRates($this->page('13-12-2026', '138.6954', '150.3000')));

        $rates = $this->repository->findByDate(new \DateTimeImmutable('2026-12-13'));
        $this->assertSame(['USD', 'EUR'], array_map(static fn (AlgerianExchangeRate $rate): string => $rate->getCurrency(), $rates));
        $this->assertSame([138.6954, 150.3], array_map(static fn (AlgerianExchangeRate $rate): float => $rate->getRate(), $rates));
    }

    public function testRateThatChangesTooMuchIsRefused(): void
    {
        $this->fetchRates($this->page('10-12-2026', '138.6954', '150.2002'));

        $this->assertSame(1, $this->fetchRates($this->page('13-12-2026', '138.7000', '15.0200')));
        $this->assertSame(2, $this->repository->count());
    }

    public function testDayFarInTheFutureIsRefused(): void
    {
        $this->assertSame(1, $this->fetchRates($this->page('11-12-2027', '138.6954', '150.2002')));
        $this->assertSame(0, $this->repository->count());
    }

    public function testFailureIsCriticalOnlyWhenTheRatesAreOld(): void
    {
        $this->fetchRates($this->page('10-12-2026', '138.6954', '150.2002'));

        foreach (['2026-12-14' => 'error', '2026-12-25' => 'critical'] as $today => $level) {
            $logger = $this->createMock(LoggerInterface::class);
            $logger->expects($this->once())->method('log')->with($level);
            $this->assertSame(1, $this->fetchRates('', $today, $logger));
        }
    }

    private function fetchRates(string $page, string $today = '2026-12-14', ?LoggerInterface $logger = null): int
    {
        $command = new FetchExchangeRatesCommand(
            new BankOfAlgeriaRates(new MockHttpClient(new MockResponse($page))),
            $this->repository,
            static::getContainer()->get(EntityManagerInterface::class),
            new MockClock($today.' 12:00:00'),
            $logger ?? new NullLogger(),
        );

        return $command(new SymfonyStyle(new ArrayInput([]), new NullOutput()));
    }

    private function page(string $date, string $usd, string $eur): string
    {
        return \sprintf('<!DOCTYPE html><html><body><table><thead><tr><th></th><th>%s</th></tr></thead><tbody><tr><td>USD</td><td>%s</td><tr><td>EUR</td><td>%s</td></tr></tbody></table></body></html>', $date, $usd, $eur);
    }
}
