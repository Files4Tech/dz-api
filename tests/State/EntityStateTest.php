<?php

namespace App\Tests\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\State\ProviderInterface;
use App\State\EntityProcessor;
use App\State\EntityProvider;
use PHPUnit\Framework\TestCase;

final class EntityStateTest extends TestCase
{
    public function testProviderUsesTheCollectionOrTheItemProvider(): void
    {
        $provider = new EntityProvider(self::provider(['a list']), self::provider(new \stdClass()));

        $this->assertSame(['a list'], $provider->provide(new GetCollection()));
        $this->assertInstanceOf(\stdClass::class, $provider->provide(new Get()));
    }

    public function testProcessorSavesOrDeletesTheData(): void
    {
        $entity = new \stdClass();
        $processor = new EntityProcessor(self::processor('persisted'), self::processor('removed'));

        $processor->process($entity, new Post());
        $this->assertSame('persisted', $entity->calledBy);

        $processor->process($entity, new Delete());
        $this->assertSame('removed', $entity->calledBy);
    }

    /**
     * @return ProviderInterface<object>
     */
    private static function provider(object|array $result): ProviderInterface
    {
        return new class($result) implements ProviderInterface {
            public function __construct(private readonly object|array $result)
            {
            }

            public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
            {
                return $this->result;
            }
        };
    }

    /**
     * @return ProcessorInterface<object, object>
     */
    private static function processor(string $name): ProcessorInterface
    {
        return new class($name) implements ProcessorInterface {
            public function __construct(private readonly string $name)
            {
            }

            public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
            {
                $data->calledBy = $this->name;

                return $data;
            }
        };
    }
}
