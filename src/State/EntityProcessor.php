<?php

namespace App\State;

use ApiPlatform\Doctrine\Common\State\PersistProcessor;
use ApiPlatform\Doctrine\Common\State\RemoveProcessor;
use ApiPlatform\Metadata\DeleteOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Example of a processor that intercepts the data written by an API (POST, PUT, PATCH, DELETE).
 *
 * API Platform calls it after the deserialization and the validation of the request body.
 * It saves or deletes the entity with the processors of API Platform for Doctrine, and
 * changes nothing. To use it, set it on an API resource that is a Doctrine entity:
 *
 *     #[ApiResource(processor: EntityProcessor::class)]
 *
 * API Platform does not call a processor for GET operations: the public APIs of the
 * site are read-only for now.
 *
 * @see https://api-platform.com/docs/core/state-processors/
 *
 * @implements ProcessorInterface<object, object|null>
 */
final readonly class EntityProcessor implements ProcessorInterface
{
    /**
     * @param ProcessorInterface<object, object> $persistProcessor
     * @param ProcessorInterface<object, null>   $removeProcessor
     */
    public function __construct(
        #[Autowire(service: PersistProcessor::class)]
        private ProcessorInterface $persistProcessor,
        #[Autowire(service: RemoveProcessor::class)]
        private ProcessorInterface $removeProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?object
    {
        if ($operation instanceof DeleteOperationInterface) {
            // Before the deletion, for example to refuse it or to log it.
            return $this->removeProcessor->process($data, $operation, $uriVariables, $context);
        }

        // Before the save, $data is the entity built from the request body: change it here.
        // $context['previous_data'] holds the entity before the changes of a PUT or PATCH.
        $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);

        // After the save, for example to send an email or a message.
        return $result;
    }
}
