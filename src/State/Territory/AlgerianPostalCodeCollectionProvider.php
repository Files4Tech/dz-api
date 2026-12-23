<?php

namespace App\State\Territory;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Territory\AlgerianPostalCode;
use App\Repository\Territory\AlgerianPostalCodeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Reads the postal codes, filtered by the "wilaya" and "commune" query parameters
 * (/postal-codes?wilaya=59, /postal-codes?commune=5901), with the same rules as the communes.
 *
 * @implements ProviderInterface<AlgerianPostalCode>
 */
final readonly class AlgerianPostalCodeCollectionProvider implements ProviderInterface
{
    public function __construct(
        private AlgerianPostalCodeRepository $repository,
    ) {
    }

    /**
     * @return list<AlgerianPostalCode>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $request = $context['request'] ?? null;
        $query = $request instanceof Request ? $request->query->all() : [];

        $wilaya = null;
        if (isset($query['wilaya'])) {
            if (!\is_string($query['wilaya']) || !preg_match('/^\d+$/', $query['wilaya'])) {
                throw new BadRequestHttpException('The "wilaya" parameter must be the code of a wilaya, for example 59.');
            }
            $wilaya = str_pad(ltrim($query['wilaya'], '0'), 2, '0', \STR_PAD_LEFT);
        }

        $commune = null;
        if (isset($query['commune'])) {
            if (!\is_string($query['commune']) || !preg_match('/^\d{4}$/', $query['commune'])) {
                throw new BadRequestHttpException('The "commune" parameter must be the code of a commune with 4 digits, for example 5901.');
            }
            $commune = $query['commune'];
        }

        return $this->repository->findForApi($wilaya, $commune);
    }
}
