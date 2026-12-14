<?php

namespace App\Service\Api;

use App\Entity\Calendar\AlgerianHoliday;
use App\Entity\Calendar\AlgerianSchoolHoliday;
use App\Entity\Finance\AlgerianExchangeRate;
use App\Entity\Territory\AlgerianCommune;
use App\Entity\Territory\AlgerianDaira;
use App\Entity\Territory\AlgerianPostalCode;
use App\Entity\Territory\AlgerianWilaya;
use App\Repository\Analytics\ApiCallRepository;
use App\Repository\Api\ApiServiceRepository;
use Doctrine\DBAL\Exception as DatabaseException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * The state of each API service, for the public status page. A service works when its data
 * can be read in the database and is not empty.
 *
 * The page is on the same server as the APIs: it cannot tell that the whole server is down.
 */
final readonly class ApiStatus
{
    public const DAYS = 7;

    private const DATA = [
        ApiServices::HOLIDAYS => AlgerianHoliday::class,
        ApiServices::WILAYAS => AlgerianWilaya::class,
        ApiServices::DAIRAS => AlgerianDaira::class,
        ApiServices::COMMUNES => AlgerianCommune::class,
        ApiServices::LOCATE => AlgerianCommune::class,
        ApiServices::POSTAL_CODES => AlgerianPostalCode::class,
        ApiServices::EXCHANGE_RATES => AlgerianExchangeRate::class,
        ApiServices::SCHOOL_HOLIDAYS => AlgerianSchoolHoliday::class,
    ];

    public function __construct(
        private ApiServiceRepository $services,
        private ApiCallRepository $calls,
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return array{working: bool, checked_at: \DateTimeImmutable, services: list<array{slug: string, icon: string, working: bool, success_rate: float|null, duration: int|null}>}
     */
    public function check(): array
    {
        $now = $this->clock->now();
        try {
            $statistics = $this->calls->getStatisticsByService($now->modify(\sprintf('-%d days', self::DAYS)));
            $services = [];
            foreach ($this->services->findActive() as $service) {
                $slug = (string) $service->getSlug();
                if (isset(self::DATA[$slug])) {
                    $services[] = [
                        'slug' => $slug,
                        'icon' => (string) $service->getIcon(),
                        'working' => $this->hasData(self::DATA[$slug]),
                        'success_rate' => $statistics[$slug]['success_rate'] ?? null,
                        'duration' => $statistics[$slug]['duration'] ?? null,
                    ];
                }
            }
        } catch (DatabaseException $exception) {
            $this->logger->error('The status page cannot read the database: {message}', ['message' => $exception->getMessage()]);
            $services = array_map(
                static fn (string $slug): array => ['slug' => $slug, 'icon' => ApiServices::ICONS[$slug], 'working' => false, 'success_rate' => null, 'duration' => null],
                array_keys(self::DATA),
            );
        }

        return [
            'working' => !\in_array(false, array_column($services, 'working'), true),
            'checked_at' => $now,
            'services' => $services,
        ];
    }

    /**
     * @param class-string $class
     */
    private function hasData(string $class): bool
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(item)')
            ->from($class, 'item')
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }
}
