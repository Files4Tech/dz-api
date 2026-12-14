<?php

namespace App\Tests\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Makes a request fail with the status of the server parameter TEST_ERROR_STATUS, to test the
 * error pages. config/services.yaml declares it in the test environment only.
 */
final class FailingRequestListener
{
    public const MESSAGE = 'Internal detail of the exception.';

    // After the router (32) and the locale (16). The request that renders the error page does not fail.
    #[AsEventListener(priority: 10)]
    public function __invoke(RequestEvent $event): void
    {
        $status = $event->getRequest()->server->getInt('TEST_ERROR_STATUS');
        if (0 === $status || !$event->isMainRequest()) {
            return;
        }

        throw 500 === $status ? new \RuntimeException(self::MESSAGE) : new HttpException($status, self::MESSAGE);
    }
}
