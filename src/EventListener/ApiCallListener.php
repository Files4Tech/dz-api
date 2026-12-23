<?php

namespace App\EventListener;

use App\Entity\Analytics\ApiCall;
use App\Entity\Api\ApiToken;
use App\Security\ApiTokenHandler;
use App\Service\Analytics\TrafficRecorder;
use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Records each call of the API, with its status: the successful calls, and also the
 * refused ones (401, 403, 404, 429...), which show abuses.
 *
 * App\Service\Analytics\TrafficRecorder saves the call after the response is sent.
 */
final readonly class ApiCallListener
{
    // Same paths as the "api" firewall of security.yaml.
    private const PATH = '#^/api/(?!docs)#';

    // The query string is a GPS position, which can tell where a person is: it is not recorded.
    private const PRIVATE_QUERY_PATH = '#^/api/v\d+/locate#';

    public function __construct(
        private TrafficRecorder $recorder,
        private ClockInterface $clock,
    ) {
    }

    // The last listener of kernel.response, so that the duration covers the whole response.
    #[AsEventListener(KernelEvents::RESPONSE, priority: -1024)]
    public function __invoke(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || $request->isMethod('OPTIONS') || !preg_match(self::PATH, $request->getPathInfo()) || null === $request->getClientIp()) {
            return;
        }

        $start = $request->server->get('REQUEST_TIME_FLOAT');
        $token = $request->attributes->get(ApiTokenHandler::REQUEST_ATTRIBUTE);

        $this->recorder->record((new ApiCall(
            $request->getMethod(),
            preg_match(self::PRIVATE_QUERY_PATH, $request->getPathInfo()) ? $request->getPathInfo() : $request->getRequestUri(),
            $event->getResponse()->getStatusCode(),
            $request->getClientIp(),
            $this->clock->now(),
        ))
            ->setToken($token instanceof ApiToken ? $token : null)
            ->setUserAgent($request->headers->get('User-Agent'))
            ->setDuration(is_numeric($start) ? max(0, (int) round((microtime(true) - (float) $start) * 1000)) : null));
    }
}
