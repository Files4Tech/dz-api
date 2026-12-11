<?php

namespace App\Security;

use App\EventListener\AdminLocaleListener;
use Scheb\TwoFactorBundle\Security\Authentication\Token\TwoFactorTokenInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

/**
 * Sends the user back to the page that asked for the login. Without such a page, sends
 * administrators to the admin dashboard and the other users to their account page.
 * A member who did not confirm the email address sees the banner of the confirmation
 * there, and the token buttons are disabled.
 */
final class LoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    use TargetPathTrait;

    private const FIREWALL = 'main';

    public function __construct(
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): RedirectResponse
    {
        // The back office uses the language of the login page.
        AdminLocaleListener::rememberLocale($request);

        // The password is right, the code is still missing. This token has no role yet: the final
        // page is chosen after the code, when this handler runs again.
        if ($token instanceof TwoFactorTokenInterface) {
            return new RedirectResponse($this->urlGenerator->generate('2fa_login'));
        }

        $targetPath = $this->getTargetPath($request->getSession(), self::FIREWALL);
        if (null !== $targetPath) {
            $this->removeTargetPath($request->getSession(), self::FIREWALL);

            return new RedirectResponse($targetPath);
        }

        $route = $this->accessDecisionManager->decide($token, ['ROLE_ADMIN']) ? 'admin' : 'app_account';

        return new RedirectResponse($this->urlGenerator->generate($route));
    }
}
