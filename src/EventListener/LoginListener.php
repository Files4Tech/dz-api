<?php

namespace App\EventListener;

use App\Entity\Account\User;
use App\Entity\Account\UserLogin;
use App\Service\Analytics\TrafficRecorder;
use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Debug\TraceableAuthenticator;
use Symfony\Component\Security\Http\Authenticator\FormLoginAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Records each attempt to log in with the login form, successful or not.
 *
 * The API tokens and the "remember me" cookie also log users in, on every request:
 * these logins are not recorded. The API calls have their own log (ApiCallListener).
 */
final readonly class LoginListener
{
    public function __construct(
        private TrafficRecorder $recorder,
        private ClockInterface $clock,
    ) {
    }

    #[AsEventListener]
    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$this->isLoginForm($event->getAuthenticator()) || !$user instanceof User) {
            return;
        }

        $this->recorder->record($this->createLogin($event->getRequest(), true)
            ->setUser($user)
            ->setIdentifier($user->getUserIdentifier()));
    }

    #[AsEventListener]
    public function onLoginFailure(LoginFailureEvent $event): void
    {
        if (!$this->isLoginForm($event->getAuthenticator())) {
            return;
        }

        $badge = $event->getPassport()?->getBadge(UserBadge::class);
        $login = $this->createLogin($event->getRequest(), false);
        if ($badge instanceof UserBadge) {
            $login->setIdentifier($badge->getUserIdentifier());
            try {
                $user = $badge->getUser();
                $login->setUser($user instanceof User ? $user : null);
            } catch (\Throwable) {
                // An unknown email address: the login keeps the identifier only.
            }
        }

        $this->recorder->record($login);
    }

    private function isLoginForm(AuthenticatorInterface $authenticator): bool
    {
        // In debug mode, the profiler wraps each authenticator.
        if ($authenticator instanceof TraceableAuthenticator) {
            $authenticator = $authenticator->getAuthenticator();
        }

        return $authenticator instanceof FormLoginAuthenticator;
    }

    private function createLogin(Request $request, bool $successful): UserLogin
    {
        return (new UserLogin())
            ->setLoggedInAt($this->clock->now())
            ->setIpAddress($request->getClientIp())
            ->setUserAgent($request->headers->get('User-Agent'))
            ->setSuccessful($successful);
    }
}
