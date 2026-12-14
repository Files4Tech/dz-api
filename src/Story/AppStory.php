<?php

namespace App\Story;

use App\Factory\Account\UserFactory;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Factory\Docs\ChangelogVersionFactory;
use App\Service\Api\ApiServices;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Zenstruck\Foundry\Attribute\AsFixture;
use Zenstruck\Foundry\Story;

/**
 * Development data. The password of every account is UserFactory::DEFAULT_PASSWORD.
 *
 * The API tokens of DEV_TOKENS are known, to call the API with cURL. Never load
 * these fixtures in production.
 */
#[AsFixture(name: 'main')]
final class AppStory extends Story
{
    /**
     * @var array<string, array<string, string>> email => [service slug => token]
     */
    public const DEV_TOKENS = [
        'admin@example.com' => [
            ApiServices::HOLIDAYS => 'dzapi_dev_admin_holidays',
            ApiServices::WILAYAS => 'dzapi_dev_admin_wilayas',
            ApiServices::DAIRAS => 'dzapi_dev_admin_dairas',
            ApiServices::COMMUNES => 'dzapi_dev_admin_communes',
            ApiServices::LOCATE => 'dzapi_dev_admin_locate',
            ApiServices::POSTAL_CODES => 'dzapi_dev_admin_postal_codes',
            ApiServices::EXCHANGE_RATES => 'dzapi_dev_admin_exchange_rates',
            ApiServices::SCHOOL_HOLIDAYS => 'dzapi_dev_admin_school_holidays',
        ],
        'user@example.com' => [
            ApiServices::HOLIDAYS => 'dzapi_dev_user_holidays',
        ],
    ];

    public function __construct(
        #[Autowire(env: 'MARQUE')]
        private readonly string $brand,
    ) {
    }

    public function build(): void
    {
        $services = ApiServiceFactory::createDefaults();
        ChangelogVersionFactory::createHistory();

        $users = [
            'admin@example.com' => UserFactory::new()->admin()->create([
                'email' => 'admin@example.com',
                'firstName' => 'Admin',
                'lastName' => $this->brand,
            ]),
            'user@example.com' => UserFactory::createOne([
                'email' => 'user@example.com',
                'firstName' => 'Amine',
                'lastName' => 'Benali',
            ]),
        ];

        foreach (self::DEV_TOKENS as $email => $tokens) {
            foreach ($tokens as $slug => $plainToken) {
                ApiTokenFactory::createOne(['user' => $users[$email], 'service' => $services[$slug], 'plainToken' => $plainToken]);
            }
        }

        // A revoked token, to see how the account page and the back office show it.
        ApiTokenFactory::new()->revoked()->create(['user' => $users['user@example.com'], 'service' => $services[ApiServices::WILAYAS]]);

        // Other members: some have a token, for one service or for each service.
        foreach (UserFactory::createMany(10) as $index => $user) {
            $slugs = match ($index % 3) {
                0 => [],
                1 => [ApiServices::HOLIDAYS],
                default => array_keys($services),
            };
            foreach ($slugs as $slug) {
                ApiTokenFactory::createOne(['user' => $user, 'service' => $services[$slug]]);
            }
        }
    }
}
