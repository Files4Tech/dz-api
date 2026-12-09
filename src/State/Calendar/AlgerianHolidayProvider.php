<?php

namespace App\State\Calendar;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Calendar\AlgerianHoliday;
use App\Enum\Calendar\HolidayType;
use App\Repository\Calendar\AlgerianHolidayRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Reads the holidays of the year of the URL (/algerian-holidays/2027), or of the current
 * year (/algerian-holidays). The route accepts only years with 4 digits. The "type" query
 * parameter filters the holidays.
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
        $request = $context['request'] ?? null;
        $query = $request instanceof Request ? $request->query->all() : [];

        $year = (int) ($uriVariables['year'] ?? $this->clock->now()->format('Y'));

        $type = null;
        if (isset($query['type'])) {
            $type = \is_string($query['type']) ? HolidayType::tryFrom($query['type']) : null;
            if (null === $type) {
                throw new BadRequestHttpException('The "type" parameter must be national, religious or exceptional.');
            }
        }

        return $this->repository->findByYear($year, $type);
    }
}
