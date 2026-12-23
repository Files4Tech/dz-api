<?php

namespace App\Controller\Account;

use App\Entity\Account\User;
use App\Entity\Api\ApiToken;
use App\Entity\Account\UserLogin;
use App\Repository\Account\UserLoginRepository;
use App\Repository\Api\ApiServiceRepository;
use App\Repository\Api\ApiTokenRepository;
use App\Service\Analytics\UserAgentParser;
use App\Service\Api\ApiServices;
use App\Service\Api\ApiUsage;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class AccountController extends AbstractController
{
    private const CSRF_TOKEN_ID = 'api_token';

    /** The number of logins in the history of the account page. */
    private const LOGIN_HISTORY_SIZE = 10;

    public function __construct(
        private readonly ApiServiceRepository $serviceRepository,
        private readonly ApiTokenRepository $tokenRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ClockInterface $clock,
        private readonly UserLoginRepository $loginRepository,
        private readonly UserAgentParser $userAgentParser,
        private readonly ApiUsage $apiUsage,
    ) {
    }

    #[Route('/account', name: 'app_account', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, Request $request): Response
    {
        $tokens = $this->tokenRepository->findByUserIndexedByService($user);

        return $this->render('account/index.html.twig', [
            'services' => $this->serviceRepository->findActive(),
            'tokens' => $tokens,
            'quotas' => $this->apiUsage->getQuotas($tokens),
            'usage' => $this->apiUsage->getHistory($user),
            'last_login' => $this->loginRepository->findLastSuccessful($user),
            'logins' => array_map(
                fn (UserLogin $login): array => $this->describeLogin($login, $request->getLocale()),
                $this->loginRepository->findRecent($user, self::LOGIN_HISTORY_SIZE),
            ),
        ]);
    }

    /**
     * Creates the token of the user for a service, or replaces it: the old token stops working.
     */
    #[Route('/account/tokens/{slug}', name: 'app_account_token_generate', requirements: ['slug' => '[a-z0-9-]+'], methods: ['POST'])]
    public function generateToken(#[CurrentUser] User $user, string $slug, Request $request): RedirectResponse
    {
        $this->checkCsrfToken($request);
        $service = $this->serviceRepository->findActiveBySlug($slug) ?? throw $this->createNotFoundException();

        if (!$user->isVerified()) {
            $this->addFlash('error', 'account.tokens.not_verified');

            return $this->redirectToRoute('app_account');
        }

        $token = $this->tokenRepository->findOneBy(['user' => $user, 'service' => $service]);

        if ($token?->isRevoked()) {
            $this->addFlash('error', 'account.tokens.revoked_help');

            return $this->redirectToRoute('app_account');
        }

        $plainToken = ApiToken::generatePlainToken();
        if (null === $token) {
            $this->entityManager->persist(new ApiToken($user, $service, $plainToken));
        } else {
            $token->replaceToken($plainToken);
        }
        $this->entityManager->flush();

        // The token is shown once, on the next page: only its hash is stored.
        $this->addFlash('api_token', [
            'service' => $slug,
            'token' => $plainToken,
            'example' => isset(ApiServices::EXAMPLE_PATHS[$slug]) ? $request->getSchemeAndHttpHost().ApiServices::EXAMPLE_PATHS[$slug] : null,
        ]);

        return $this->redirectToRoute('app_account');
    }

    #[Route('/account/tokens/{slug}/delete', name: 'app_account_token_delete', requirements: ['slug' => '[a-z0-9-]+'], methods: ['POST'])]
    public function deleteToken(#[CurrentUser] User $user, string $slug, Request $request): RedirectResponse
    {
        $this->checkCsrfToken($request);
        $token = $this->tokenRepository->findOneBy([
            'user' => $user,
            'service' => $this->serviceRepository->findOneBy(['slug' => $slug]) ?? throw $this->createNotFoundException(),
        ]) ?? throw $this->createNotFoundException();

        // Deleting a revoked token would let the user create a new one.
        if ($token->isRevoked()) {
            $this->addFlash('error', 'account.tokens.revoked_help');

            return $this->redirectToRoute('app_account');
        }

        $this->entityManager->remove($token);
        $this->entityManager->flush();
        $this->addFlash('success', 'account.tokens.deleted');

        return $this->redirectToRoute('app_account');
    }

    /**
     * Stops the calls with the token for a while: the member keeps the same key and can
     * reactivate it. A key that leaked must be regenerated instead.
     */
    #[Route('/account/tokens/{slug}/suspend', name: 'app_account_token_suspend', requirements: ['slug' => '[a-z0-9-]+'], methods: ['POST'])]
    public function suspendToken(#[CurrentUser] User $user, string $slug, Request $request): RedirectResponse
    {
        $token = $this->findTokenOfMember($user, $slug, $request);
        if (null !== $token) {
            $token->suspend($this->clock->now());
            $this->entityManager->flush();
            $this->addFlash('success', 'account.tokens.suspended_message');
        }

        return $this->redirectToRoute('app_account');
    }

    #[Route('/account/tokens/{slug}/resume', name: 'app_account_token_resume', requirements: ['slug' => '[a-z0-9-]+'], methods: ['POST'])]
    public function resumeToken(#[CurrentUser] User $user, string $slug, Request $request): RedirectResponse
    {
        $token = $this->findTokenOfMember($user, $slug, $request);
        if (null !== $token) {
            $token->resume();
            $this->entityManager->flush();
            $this->addFlash('success', 'account.tokens.resumed_message');
        }

        return $this->redirectToRoute('app_account');
    }

    /**
     * The token of the member for the service, or null with an error message when an
     * administrator revoked it: the member cannot change a revoked token.
     */
    private function findTokenOfMember(User $user, string $slug, Request $request): ?ApiToken
    {
        $this->checkCsrfToken($request);
        $token = $this->tokenRepository->findOneBy([
            'user' => $user,
            'service' => $this->serviceRepository->findOneBy(['slug' => $slug]) ?? throw $this->createNotFoundException(),
        ]) ?? throw $this->createNotFoundException();

        if ($token->isRevoked()) {
            $this->addFlash('error', 'account.tokens.revoked_help');

            return null;
        }

        return $token;
    }

    /**
     * @return array{at: \DateTimeImmutable, successful: bool, device: string, city: ?string, country: ?string, countryName: ?string, ip: ?string}
     */
    private function describeLogin(UserLogin $login, string $locale): array
    {
        $country = $login->getCountry();
        if (null !== $country && !Countries::exists($country)) {
            $country = null;
        }

        return [
            'at' => $login->getLoggedInAt(),
            'successful' => $login->isSuccessful(),
            'device' => implode(' · ', array_filter([
                $this->userAgentParser->getBrowser($login->getUserAgent()),
                $this->userAgentParser->getOperatingSystem($login->getUserAgent()),
            ])),
            'city' => $login->getCity(),
            'country' => $country,
            'countryName' => null !== $country ? Countries::getName($country, $locale) : null,
            'ip' => $login->getIpAddress(),
        ];
    }

    private function checkCsrfToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid(self::CSRF_TOKEN_ID, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }
}
