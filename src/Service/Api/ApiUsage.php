<?php

namespace App\Service\Api;

use App\Entity\Account\User;
use App\Entity\Api\ApiToken;
use App\Repository\Analytics\ApiCallRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * The API calls of a member, for the account page: the quota of each token, and the calls
 * of the last 30 days.
 */
final readonly class ApiUsage
{
    public const DAYS = 30;

    public function __construct(
        private ApiCallRepository $calls,
        #[Target('api_token')]
        private RateLimiterFactoryInterface $apiTokenLimiter,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param array<string, ApiToken> $tokens
     *
     * @return array<string, array{limit: int, used: int}> Indexed like $tokens
     */
    public function getQuotas(array $tokens): array
    {
        return array_map(function (ApiToken $token): array {
            // Same key as App\EventListener\ApiQuotaListener. 0 reads the state without counting a call.
            $quota = $this->apiTokenLimiter->create((string) $token->getId())->consume(0);

            return ['limit' => $quota->getLimit(), 'used' => $quota->getLimit() - $quota->getRemainingTokens()];
        }, $tokens);
    }

    /**
     * @return array{days: list<array{date: \DateTimeImmutable, calls: int, errors: int}>, calls: int, errors: int, max: int}
     */
    public function getHistory(User $user): array
    {
        $now = $this->clock->now();
        $since = $now->modify('midnight')->modify(\sprintf('-%d days', self::DAYS - 1));
        $rows = $this->calls->countByDayOfMember($user, $since);

        $days = [];
        for ($date = $since; $date <= $now; $date = $date->modify('+1 day')) {
            $days[] = ['date' => $date, ...$rows[$date->format('Y-m-d')] ?? ['calls' => 0, 'errors' => 0]];
        }

        return [
            'days' => $days,
            'calls' => array_sum(array_column($days, 'calls')),
            'errors' => array_sum(array_column($days, 'errors')),
            'max' => max(1, ...array_column($days, 'calls')),
        ];
    }
}
