<?php

namespace App\Factory\Api;

use App\Api\ApiServices;
use App\Entity\Api\ApiService;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<ApiService>
 */
final class ApiServiceFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return ApiService::class;
    }

    /**
     * The services of App\Api\ApiServices, as app:api:sync-services creates them.
     *
     * @return array<string, ApiService> indexed by slug
     */
    public static function createDefaults(): array
    {
        $services = [];
        $position = 0;
        foreach (ApiServices::ICONS as $slug => $icon) {
            ++$position;
            $services[$slug] = self::repository()->findOneBy(['slug' => $slug])
                ?? self::createOne(['slug' => $slug, 'icon' => $icon, 'position' => $position]);
        }

        return $services;
    }

    public function inactive(): self
    {
        return $this->with(['active' => false]);
    }

    protected function defaults(): array
    {
        return [
            'slug' => self::faker()->unique()->slug(2),
            'icon' => 'code',
        ];
    }
}
