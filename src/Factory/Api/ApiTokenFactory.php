<?php

namespace App\Factory\Api;

use App\Entity\Api\ApiToken;
use App\Factory\Account\UserFactory;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Pass "plainToken" to know the token, for example to call the API in a test.
 *
 * @extends PersistentObjectFactory<ApiToken>
 */
final class ApiTokenFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return ApiToken::class;
    }

    public function revoked(): self
    {
        return $this->afterInstantiate(static function (ApiToken $token): void {
            $token->revoke(new \DateTimeImmutable('-1 day'));
        });
    }

    public function suspended(): self
    {
        return $this->afterInstantiate(static function (ApiToken $token): void {
            $token->suspend(new \DateTimeImmutable('-1 hour'));
        });
    }

    protected function defaults(): array
    {
        return [
            'user' => UserFactory::new(),
            'service' => ApiServiceFactory::new(),
            'plainToken' => ApiToken::generatePlainToken(),
        ];
    }
}
