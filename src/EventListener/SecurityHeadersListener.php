<?php

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Adds a Content Security Policy to the pages of the site: the browser runs only the
 * scripts and styles of the site, so an injected <script> or an inline event handler
 * does not run. The other security headers are in public/.htaccess.
 *
 * The back office (EasyAdmin) and the profiler are excluded: they use inline scripts.
 * The web profiler adds its own nonces to this header in dev (ContentSecurityPolicyHandler).
 */
#[AsEventListener(KernelEvents::RESPONSE, priority: -10)]
final readonly class SecurityHeadersListener
{
    private const EXCLUDED_PATHS = '#^/(admin|_profiler|_wdt|api)(/|$)#';

    public function __construct(
        #[Autowire(param: 'kernel.debug')]
        private bool $debug,
    ) {
    }

    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest() || preg_match(self::EXCLUDED_PATHS, $event->getRequest()->getPathInfo())) {
            return;
        }

        $headers = $event->getResponse()->headers;
        if ($headers->has('Content-Security-Policy')) {
            return;
        }

        // The hot reload of FrankenPHP loads its scripts from jsDelivr, in dev only (templates/base.html.twig).
        $scripts = $this->debug ? "'self' https://cdn.jsdelivr.net" : "'self'";
        $headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            'script-src '.$scripts,
            "style-src 'self'",
            "img-src 'self' data:",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]));
        // Another site opened from a page cannot reach this page with window.opener.
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
    }
}
