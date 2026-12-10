<?php

namespace App\Security;

use App\Entity\Api\ApiToken;
use App\Repository\Api\ApiTokenRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/**
 * Finds the user of the token sent in the "Authorization: Bearer" header of an API call.
 *
 * The token is kept in a request attribute: ApiServiceVoter checks its service,
 * and ApiQuotaListener counts the calls of the token.
 */
final readonly class ApiTokenHandler implements AccessTokenHandlerInterface
{
    public const REQUEST_ATTRIBUTE = '_api_token';

    public function __construct(
        private ApiTokenRepository $tokens,
        private RequestStack $requestStack,
        private ClockInterface $clock,
    ) {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $token = $this->tokens->findOneByPlainToken($accessToken);
        // Only a confirmed member can create a token: the second check covers a token created some other way.
        if (!$token instanceof ApiToken || !$token->isUsable() || !$token->getUser()->isVerified()) {
            throw new BadCredentialsException('Invalid API token.');
        }

        $this->tokens->markAsUsed($token, $this->clock->now());
        $this->requestStack->getCurrentRequest()?->attributes->set(self::REQUEST_ATTRIBUTE, $token);

        $user = $token->getUser();

        return new UserBadge($user->getUserIdentifier(), static fn () => $user);
    }
}
