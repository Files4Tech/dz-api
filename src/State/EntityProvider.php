<?php

namespace App\State;

use ApiPlatform\Doctrine\Orm\State\CollectionProvider;
use ApiPlatform\Doctrine\Orm\State\ItemProvider;
use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Example of a provider that intercepts the data read by an API, before serialization.
 *
 * It reads the entities with the providers of API Platform for Doctrine, then returns them
 * unchanged. To use it, set it on an API resource that is a Doctrine entity:
 *
 *     #[ApiResource(provider: EntityProvider::class)]
 *
 * Copy this class to change the data of one API: hide items, add computed values...
 * A provider with its own query, such as Calendar\AlgerianHolidayProvider, implements
 * ProviderInterface without decorating these providers.
 *
 * @see https://api-platform.com/docs/core/state-providers/
 *
 * @implements ProviderInterface<object>
 */
final readonly class EntityProvider implements ProviderInterface
{
    /**
     * @param ProviderInterface<object> $collectionProvider
     * @param ProviderInterface<object> $itemProvider
     */
    public function __construct(
        #[Autowire(service: CollectionProvider::class)]
        private ProviderInterface $collectionProvider,
        #[Autowire(service: ItemProvider::class)]
        private ProviderInterface $itemProvider,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof CollectionOperationInterface) {
            // A list of entities, paginated if pagination is enabled. Change it here.
            return $this->collectionProvider->provide($operation, $uriVariables, $context);
        }

        // One entity, or null for a 404 response. Change it here.
        return $this->itemProvider->provide($operation, $uriVariables, $context);
    }
}
