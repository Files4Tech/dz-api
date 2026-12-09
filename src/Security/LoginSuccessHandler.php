<?php

namespace App\Security;

use App\EventListener\AdminLocaleListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

/**
 * Sends administrators to the admin dashboard and the other users to their account page.
 * A member who did not confirm the email address sees the banner of the confirmation
 * there, and the token buttons are disabled.
 */
final class LoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    public function __construct(
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): RedirectResponse
    {
        // The back office uses the language of the login page.
        AdminLocaleListener::rememberLocale($request);

        $route = $this->accessDecisionManager->decide($token, ['ROLE_ADMIN']) ? 'admin' : 'app_account';

        return new RedirectResponse($this->urlGenerator->generate($route));
    }
}
