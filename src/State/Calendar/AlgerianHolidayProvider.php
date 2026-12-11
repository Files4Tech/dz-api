<?php

namespace App\State\Calendar;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Calendar\AlgerianHoliday;
use App\Repository\Calendar\AlgerianHolidayRepository;
use Psr\Clock\ClockInterface;

/**
 * Reads the holidays of the year of the URL (/algerian-holidays/2027), or of the current
 * year (/algerian-holidays). The route accepts only years with 4 digits.
 *
 * @implements ProviderInterface<AlgerianHoliday>
 */
final readonly class AlgerianHolidayProvider implements ProviderInterface
{
    public function __construct(
        private AlgerianHolidayRepository $repository,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return list<AlgerianHoliday>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $year = (int) ($uriVariables['year'] ?? $this->clock->now()->format('Y'));

        return $this->repository->findByYear($year);
    }
}
