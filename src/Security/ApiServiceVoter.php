<?php

namespace App\Security;

use App\Entity\Api\ApiToken;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Grants API_SERVICE when the token of the API call belongs to the service given as subject.
 *
 * Each API resource declares its service: security: "is_granted('API_SERVICE', 'holidays')".
 *
 * @extends Voter<string, string>
 */
final class ApiServiceVoter extends Voter
{
    public const ATTRIBUTE = 'API_SERVICE';

    public function __construct(
        private readonly RequestStack $requestStack,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::ATTRIBUTE === $attribute && \is_string($subject);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $apiToken = $this->requestStack->getCurrentRequest()?->attributes->get(ApiTokenHandler::REQUEST_ATTRIBUTE);
        if (!$apiToken instanceof ApiToken) {
            return false;
        }

        $service = $apiToken->getService();

        return $service->getSlug() === $subject && $service->isActive();
    }
}
