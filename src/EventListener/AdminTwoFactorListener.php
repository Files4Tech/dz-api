<?php

namespace App\EventListener;

use App\Entity\Account\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * The back office requires the two-factor authentication: an administrator without it
 * is sent to the page that turns it on. The members choose.
 *
 * If an administrator loses the phone: bin/console app:account:disable-two-factor <email>.
 *
 * Priority 4: after the firewall (8), which loads the user.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 4)]
final readonly class AdminTwoFactorListener
{
    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest() || !preg_match('#^/admin(/|$)#', $event->getRequest()->getPathInfo())) {
            return;
        }

        $user = $this->security->getUser();
        if ($user instanceof User && !$user->isTotpAuthenticationEnabled() && $this->security->isGranted('ROLE_ADMIN')) {
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_account_two_factor')));
        }
    }
}
