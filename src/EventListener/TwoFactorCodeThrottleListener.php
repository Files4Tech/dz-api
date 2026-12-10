<?php

namespace App\EventListener;

use App\Entity\Account\User;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorAuthenticationEvent;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorAuthenticationEvents;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorCodeEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;

/**
 * Limits the codes of the two-factor authentication to 5 tries in 15 minutes per user
 * (limiter two_factor_code). The login_throttling of the firewall covers the password
 * only, not this second step.
 */
final readonly class TwoFactorCodeThrottleListener
{
    public function __construct(private RateLimiterFactoryInterface $twoFactorCodeLimiter)
    {
    }

    #[AsEventListener(TwoFactorAuthenticationEvents::CHECK)]
    public function onCheck(TwoFactorCodeEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        $limit = $this->twoFactorCodeLimiter->create((string) $user->getId())->consume();
        if (!$limit->isAccepted()) {
            throw new TooManyLoginAttemptsAuthenticationException((int) ceil(($limit->getRetryAfter()->getTimestamp() - time()) / 60));
        }
    }

    #[AsEventListener(TwoFactorAuthenticationEvents::SUCCESS)]
    public function onSuccess(TwoFactorAuthenticationEvent $event): void
    {
        $user = $event->getToken()->getUser();
        if ($user instanceof User) {
            $this->twoFactorCodeLimiter->create((string) $user->getId())->reset();
        }
    }
}
