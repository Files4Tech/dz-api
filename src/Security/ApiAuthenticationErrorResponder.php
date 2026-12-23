<?php

namespace App\Security;

use App\Service\Api\ApiProblem;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * The 401 responses of the API, in JSON: a token is missing, unknown, suspended or revoked.
 *
 * The WWW-Authenticate header follows RFC 6750, section 3.
 */
final class ApiAuthenticationErrorResponder implements AuthenticationEntryPointInterface, AuthenticationFailureHandlerInterface
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire(env: 'MARQUE')]
        private readonly string $realm,
    ) {
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return $this->unauthorized(
            \sprintf('An API token is required. Send it in the header "Authorization: Bearer <token>". Create a token in your account: %s', $this->accountUrl()),
            \sprintf('Bearer realm="%s"', $this->realm),
        );
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return $this->unauthorized(
            \sprintf('The API token is invalid, suspended or revoked. Check it in your account: %s', $this->accountUrl()),
            \sprintf('Bearer realm="%s", error="invalid_token"', $this->realm),
        );
    }

    private function accountUrl(): string
    {
        return $this->urlGenerator->generate('app_account', ['_locale' => 'en'], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    private function unauthorized(string $detail, string $challenge): Response
    {
        return ApiProblem::response(Response::HTTP_UNAUTHORIZED, $detail, ['WWW-Authenticate' => $challenge]);
    }
}
