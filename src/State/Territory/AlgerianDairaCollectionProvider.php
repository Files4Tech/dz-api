<?php

namespace App\State\Territory;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Territory\AlgerianDaira;
use App\Repository\Territory\AlgerianDairaRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Reads the daïras, or the daïras of one wilaya with the "wilaya" query parameter
 * (/dairas?wilaya=25). As for the wilayas, the zeros on the left of the code are ignored.
 *
 * @implements ProviderInterface<AlgerianDaira>
 */
final readonly class AlgerianDairaCollectionProvider implements ProviderInterface
{
    public function __construct(
        private AlgerianDairaRepository $repository,
    ) {
    }

    /**
     * @return list<AlgerianDaira>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $request = $context['request'] ?? null;
        $query = $request instanceof Request ? $request->query->all() : [];

        if (!isset($query['wilaya'])) {
            return $this->repository->findForApi();
        }

        if (!\is_string($query['wilaya']) || !preg_match('/^\d+$/', $query['wilaya'])) {
            throw new BadRequestHttpException('The "wilaya" parameter must be the code of a wilaya, for example 25.');
        }

        $code = ltrim($query['wilaya'], '0');
        // No wilaya has a code with 3 digits or more: the list is empty.
        if ('' === $code || \strlen($code) > 2) {
            return [];
        }

        return $this->repository->findForApi(str_pad($code, 2, '0', \STR_PAD_LEFT));
    }
}
