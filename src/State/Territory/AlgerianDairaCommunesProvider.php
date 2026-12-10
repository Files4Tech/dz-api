<?php

namespace App\State\Territory;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Territory\AlgerianCommune;
use App\Repository\Territory\AlgerianDairaRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the communes of the daïra of the URL (/dairas/2502/communes). An unknown daïra
 * gives a 404 error, not an empty list, so that a wrong code is visible.
 *
 * @implements ProviderInterface<AlgerianCommune>
 */
final readonly class AlgerianDairaCommunesProvider implements ProviderInterface
{
    public function __construct(
        private AlgerianDairaRepository $repository,
    ) {
    }

    /**
     * @return list<AlgerianCommune>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $daira = $this->repository->findOneBy(['code' => (string) $uriVariables['code']])
            ?? throw new NotFoundHttpException('No daïra has this code.');

        // A commune without a code is not in the API yet: the next import gives it one.
        return array_values(array_filter($daira->getCommunes()->toArray(), static fn (AlgerianCommune $commune): bool => null !== $commune->getCode()));
    }
}
