<?php

namespace App\EventListener;

use App\Service\Api\ApiProblem;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Turns every exception of an API call into a JSON error with a message in English.
 *
 * The 401 and 429 errors do not come from here: see App\Security\ApiAuthenticationErrorResponder
 * and App\EventListener\ApiQuotaListener.
 *
 * Priority -64: after the firewall (1), which handles the authentication errors,
 * and after the log of the exception (0), but before API Platform (-96).
 */
#[AsEventListener(KernelEvents::EXCEPTION, priority: -64)]
final readonly class ApiExceptionListener
{
    // Same paths as the "api" firewall of security.yaml.
    private const PATH = '#^/api/(?!docs)#';

    /**
     * @param array<class-string<\Throwable>, int> $exceptionToStatus
     */
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        #[Autowire('%api_platform.exception_to_status%')]
        private array $exceptionToStatus,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        if (!preg_match(self::PATH, $event->getRequest()->getPathInfo())) {
            return;
        }

        $exception = $event->getThrowable();
        $status = $this->getStatus($exception);
        $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

        $event->setResponse(ApiProblem::response($status, $this->getDetail($status, $exception), $headers));
    }

    private function getStatus(\Throwable $exception): int
    {
        if ($exception instanceof HttpExceptionInterface) {
            return $exception->getStatusCode();
        }

        foreach ($this->exceptionToStatus as $class => $status) {
            if ($exception instanceof $class) {
                return $status;
            }
        }

        return Response::HTTP_INTERNAL_SERVER_ERROR;
    }

    private function getDetail(int $status, \Throwable $exception): string
    {
        return match (true) {
            Response::HTTP_FORBIDDEN === $status => 'Your API token does not give access to this API, or this API is disabled.',
            Response::HTTP_NOT_FOUND === $status => \sprintf(
                'This resource does not exist. Check the URL and its parameters in the documentation: %s',
                $this->url('app_docs'),
            ),
            Response::HTTP_METHOD_NOT_ALLOWED === $status => 'This HTTP method is not allowed. The API accepts GET requests only.',
            // The message of a server error can reveal the code or the database: it is only logged.
            $status >= 500 => \sprintf(
                'An internal error occurred. Try again later. If the error persists, contact us: %s',
                $this->url('app_contact'),
            ),
            // The other client errors, such as 400, keep the message written in the code of the API.
            '' !== $exception->getMessage() => $exception->getMessage(),
            default => Response::$statusTexts[$status] ?? 'Error',
        };
    }

    private function url(string $route): string
    {
        return $this->urlGenerator->generate($route, ['_locale' => 'en'], UrlGeneratorInterface::ABSOLUTE_URL);
    }
}
