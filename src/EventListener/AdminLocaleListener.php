<?php

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Sets the locale of the back office. The /admin URLs have no locale, so the locale
 * is kept in the session: LoginSuccessHandler stores the locale of the login page, and
 * the language menu of the back office changes it with the "_locale" query parameter.
 *
 * Priority 20: after the router (32), before the LocaleListener of Symfony (16), which
 * gives the locale of the request to the translator.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 20)]
final class AdminLocaleListener
{
    public const SESSION_KEY = '_admin_locale';

    /**
     * @param list<string> $enabledLocales
     */
    public function __construct(
        #[Autowire('%kernel.enabled_locales%')]
        private readonly array $enabledLocales,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request->hasSession() || !str_starts_with($request->getPathInfo(), '/admin')) {
            return;
        }

        $session = $request->getSession();
        $requestedLocale = $request->query->getString('_locale');
        if ($this->isEnabled($requestedLocale)) {
            $session->set(self::SESSION_KEY, $requestedLocale);
        }

        $locale = $session->get(self::SESSION_KEY);
        if (\is_string($locale) && $this->isEnabled($locale)) {
            $request->setLocale($locale);
        }
    }

    public static function rememberLocale(Request $request): void
    {
        if ($request->hasSession()) {
            $request->getSession()->set(self::SESSION_KEY, $request->getLocale());
        }
    }

    private function isEnabled(string $locale): bool
    {
        return \in_array($locale, $this->enabledLocales, true);
    }
}
