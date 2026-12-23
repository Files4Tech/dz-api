<?php

namespace App\State\Calendar;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Calendar\AlgerianSchoolHoliday;
use App\Repository\Calendar\AlgerianSchoolHolidayRepository;
use Psr\Clock\ClockInterface;

/**
 * Reads the holidays of the school year of the URL (/school-holidays/2026-2027), or of the
 * current one (/school-holidays). A new school year starts on 1 September.
 *
 * @implements ProviderInterface<AlgerianSchoolHoliday>
 */
final readonly class AlgerianSchoolHolidayProvider implements ProviderInterface
{
    public function __construct(
        private AlgerianSchoolHolidayRepository $repository,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return list<AlgerianSchoolHoliday>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return $this->repository->findBySchoolYear($uriVariables['schoolYear'] ?? $this->getCurrentSchoolYear());
    }

    private function getCurrentSchoolYear(): string
    {
        $now = $this->clock->now();
        $firstYear = (int) $now->format('Y') - ((int) $now->format('n') < 9 ? 1 : 0);

        return \sprintf('%d-%d', $firstYear, $firstYear + 1);
    }
}
