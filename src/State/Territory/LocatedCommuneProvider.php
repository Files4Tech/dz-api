<?php

namespace App\State\Territory;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Territory\AlgerianCommune;
use App\Repository\Territory\AlgerianCommuneRepository;
use App\Service\Territory\CommuneLocator;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Finds the commune of a GPS position (/locate?lat=36.7538&lon=3.0588).
 *
 * The position is never written in a log or in an error message: it can tell where a person is.
 *
 * @implements ProviderInterface<AlgerianCommune>
 */
final readonly class LocatedCommuneProvider implements ProviderInterface
{
    public function __construct(
        private CommuneLocator $locator,
        private AlgerianCommuneRepository $repository,
        private LoggerInterface $logger,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AlgerianCommune
    {
        $request = $context['request'] ?? null;
        $query = $request instanceof Request ? $request->query->all() : [];

        $found = $this->locator->locate($this->coordinate($query, 'lat', 90, '36.7538'), $this->coordinate($query, 'lon', 180, '3.0588'))
            ?? throw new NotFoundHttpException('No commune of Algeria contains this position.');

        $commune = $this->repository->findOneInWilaya($found['wilaya'], $found['slug']);
        if (null === $commune) {
            $this->logger->error('The commune {slug} of the wilaya {wilaya} has limits but is not in the database. Run app:territory:check-limits.', $found);

            throw new NotFoundHttpException('The commune of this position has no data yet.');
        }

        return $commune;
    }

    /**
     * @param array<mixed> $query
     */
    private function coordinate(array $query, string $name, int $max, string $example): float
    {
        $value = $query[$name] ?? null;
        if (!\is_string($value) || !preg_match('/^-?\d{1,3}(\.\d+)?$/', $value) || abs((float) $value) > $max) {
            throw new BadRequestHttpException(\sprintf('The "%s" parameter must be a number of degrees between -%2$d and %2$d, with a dot, for example %3$s.', $name, $max, $example));
        }

        return (float) $value;
    }
}
