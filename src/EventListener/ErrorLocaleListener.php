<?php

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Shows the error page of an unknown URL, such as /en/unknown, in the language of the URL.
 *
 * When no route matches, the router does not set the _locale attribute, and the error
 * page would use the default language. Symfony's ErrorListener (priority -128) copies the
 * locale of this request to the request that renders the error page.
 */
#[AsEventListener(KernelEvents::EXCEPTION)]
final readonly class ErrorLocaleListener
{
    /**
     * @param list<string> $enabledLocales
     */
    public function __construct(
        #[Autowire(param: 'kernel.enabled_locales')]
        private array $enabledLocales,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if ($request->attributes->has('_locale')) {
            return;
        }

        $prefix = explode('/', ltrim($request->getPathInfo(), '/'))[0];
        if (\in_array($prefix, $this->enabledLocales, true)) {
            $request->setLocale($prefix);
        }
    }
}
