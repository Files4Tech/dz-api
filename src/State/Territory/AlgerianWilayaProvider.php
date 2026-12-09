<?php

namespace App\State\Territory;

use ApiPlatform\Doctrine\Orm\State\ItemProvider;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Territory\AlgerianWilaya;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Finds a wilaya by its code, whatever the number of zeros on the left:
 * /api/algerian-wilayas/1, /01 and /001 return the same wilaya, and /016 returns wilaya 16.
 *
 * @implements ProviderInterface<AlgerianWilaya>
 */
final readonly class AlgerianWilayaProvider implements ProviderInterface
{
    /**
     * @param ProviderInterface<AlgerianWilaya> $itemProvider
     */
    public function __construct(
        #[Autowire(service: ItemProvider::class)]
        private ProviderInterface $itemProvider,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?AlgerianWilaya
    {
        $code = ltrim((string) $uriVariables['code'], '0');
        // A code with 3 digits or more, such as 116, is no wilaya: API Platform answers 404.
        if (\strlen($code) > 2) {
            return null;
        }

        $uriVariables['code'] = str_pad($code, 2, '0', \STR_PAD_LEFT);

        return $this->itemProvider->provide($operation, $uriVariables, $context);
    }
}
