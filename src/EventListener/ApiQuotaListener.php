<?php

namespace App\EventListener;

use App\Entity\Api\ApiToken;
use App\Security\ApiTokenHandler;
use App\Service\Api\ApiProblem;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Counts the API calls of each token: the "api_token" limiter of rate_limiter.yaml
 * allows 1,000 calls per day. Every response gives the quota and the remaining
 * calls in the X-RateLimit-Limit and X-RateLimit-Remaining headers.
 */
final readonly class ApiQuotaListener
{
    private const REQUEST_ATTRIBUTE = '_api_quota';

    public function __construct(
        #[Target('api_token')]
        private RateLimiterFactoryInterface $apiTokenLimiter,
    ) {
    }

    // The firewall authenticates the token at priority 8.
    #[AsEventListener(KernelEvents::REQUEST, priority: 7)]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $token = $request->attributes->get(ApiTokenHandler::REQUEST_ATTRIBUTE);
        if (!$event->isMainRequest() || !$token instanceof ApiToken) {
            return;
        }

        // The id of the token, not the token itself: a new token keeps the quota of the day.
        $quota = $this->apiTokenLimiter->create((string) $token->getId())->consume();
        $request->attributes->set(self::REQUEST_ATTRIBUTE, $quota);

        if (!$quota->isAccepted()) {
            $event->setResponse(ApiProblem::response(
                Response::HTTP_TOO_MANY_REQUESTS,
                \sprintf('The daily quota of %d calls of this API token is used up. Try again after the time given by the Retry-After header.', $quota->getLimit()),
                ['Retry-After' => (string) max(0, $quota->getRetryAfter()->getTimestamp() - time())],
            ));
        }
    }

    #[AsEventListener(KernelEvents::RESPONSE)]
    public function onResponse(ResponseEvent $event): void
    {
        $quota = $event->getRequest()->attributes->get(self::REQUEST_ATTRIBUTE);
        if (!$event->isMainRequest() || !$quota instanceof RateLimit) {
            return;
        }

        $event->getResponse()->headers->add([
            'X-RateLimit-Limit' => (string) $quota->getLimit(),
            'X-RateLimit-Remaining' => (string) $quota->getRemainingTokens(),
        ]);
    }
}
