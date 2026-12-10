<?php

namespace App\State\Territory;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Territory\AlgerianCommune;
use App\Repository\Territory\AlgerianCommuneRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Reads the communes, filtered by the "wilaya" and "daira" query parameters
 * (/communes?wilaya=16, /communes?daira=1601). The zeros on the left of a wilaya code
 * are ignored, as in the other APIs. A daïra code has always 4 digits.
 *
 * @implements ProviderInterface<AlgerianCommune>
 */
final readonly class AlgerianCommuneCollectionProvider implements ProviderInterface
{
    public function __construct(
        private AlgerianCommuneRepository $repository,
    ) {
    }

    /**
     * @return list<AlgerianCommune>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $request = $context['request'] ?? null;
        $query = $request instanceof Request ? $request->query->all() : [];

        $wilaya = null;
        if (isset($query['wilaya'])) {
            if (!\is_string($query['wilaya']) || !preg_match('/^\d+$/', $query['wilaya'])) {
                throw new BadRequestHttpException('The "wilaya" parameter must be the code of a wilaya, for example 16.');
            }
            $wilaya = ltrim($query['wilaya'], '0');
            // No wilaya has a code with 3 digits or more: the list is empty.
            if ('' === $wilaya || \strlen($wilaya) > 2) {
                return [];
            }
            $wilaya = str_pad($wilaya, 2, '0', \STR_PAD_LEFT);
        }

        $daira = null;
        if (isset($query['daira'])) {
            if (!\is_string($query['daira']) || !preg_match('/^\d{4}$/', $query['daira'])) {
                throw new BadRequestHttpException('The "daira" parameter must be the code of a daïra with 4 digits, for example 1601.');
            }
            $daira = $query['daira'];
        }

        return $this->repository->findForApi($wilaya, $daira);
    }
}
