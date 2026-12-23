<?php

namespace App\State\Finance;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Finance\AlgerianExchangeRate;
use App\Repository\Finance\AlgerianExchangeRateRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the rates of the latest day, of the day of the URL (/exchange-rates/2026-12-10), or of
 * one currency (/exchange-rates?currency=EUR). The bank gives no rate on some days, such as the
 * weekend: these days give a 404 error, so that nobody takes an empty list for a rate.
 *
 * @implements ProviderInterface<AlgerianExchangeRate>
 */
final readonly class AlgerianExchangeRateProvider implements ProviderInterface
{
    public function __construct(
        private AlgerianExchangeRateRepository $repository,
    ) {
    }

    /**
     * @return list<AlgerianExchangeRate>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        if (isset($uriVariables['date'])) {
            $date = $uriVariables['date'];
            // API Platform can convert the variable, because the property is a date.
            $day = $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : (string) $date;
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $day);
            $rates = false !== $date && $date->format('Y-m-d') === $day ? $this->repository->findByDate($date) : [];

            return [] !== $rates ? $rates : throw new NotFoundHttpException('There is no rate for this day.');
        }

        $request = $context['request'] ?? null;
        $query = $request instanceof Request ? $request->query->all() : [];
        if (isset($query['currency'])) {
            if (!\is_string($query['currency']) || !preg_match('/^[A-Za-z]{3}$/', $query['currency'])) {
                throw new BadRequestHttpException('The "currency" parameter must be the code of a currency with 3 letters, for example EUR.');
            }

            return $this->repository->findByCurrency(strtoupper($query['currency']));
        }

        $date = $this->repository->findLatestDate();

        return null === $date ? [] : $this->repository->findByDate($date);
    }
}
