<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Answers 304 without a body when the client already has the current version of an API
 * response: the client sends back the ETag of the response in the If-None-Match header.
 *
 * The call still reaches the site, so the token is checked and the quota counts it.
 */
#[AsEventListener(KernelEvents::RESPONSE, priority: -10)]
final readonly class ApiCacheListener
{
    // Same paths as the "api" firewall of security.yaml.
    private const PATH = '#^/api/(?!docs)#';

    public function __invoke(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();
        if (!$event->isMainRequest()
            || !$request->isMethodCacheable()
            || Response::HTTP_OK !== $response->getStatusCode()
            || !preg_match(self::PATH, $request->getPathInfo())
        ) {
            return;
        }

        if (null === $response->getEtag()) {
            $response->setEtag(hash('xxh3', (string) $response->getContent()));
        }
        // The response depends on the token: only the client can keep it, and it asks for news each time.
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-cache');

        // Apache adds "-gzip" or "-br" to the ETag of a compressed response: the client sends it back as is.
        $ifNoneMatch = $request->headers->get('If-None-Match');
        if (null !== $ifNoneMatch) {
            $request->headers->set('If-None-Match', preg_replace('/-(?:gzip|br)"/', '"', $ifNoneMatch));
        }

        $response->isNotModified($request);
    }
}
