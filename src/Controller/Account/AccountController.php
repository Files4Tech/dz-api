<?php

namespace App\Controller\Account;

use App\Entity\Account\User;
use App\Entity\Api\ApiToken;
use App\Repository\Api\ApiServiceRepository;
use App\Repository\Api\ApiTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class AccountController extends AbstractController
{
    private const CSRF_TOKEN_ID = 'api_token';

    public function __construct(
        private readonly ApiServiceRepository $serviceRepository,
        private readonly ApiTokenRepository $tokenRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/account', name: 'app_account', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): Response
    {
        return $this->render('account/index.html.twig', [
            'services' => $this->serviceRepository->findActive(),
            'tokens' => $this->tokenRepository->findByUserIndexedByService($user),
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
        $this->addFlash('api_token', ['service' => $slug, 'token' => $plainToken]);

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

    private function checkCsrfToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid(self::CSRF_TOKEN_ID, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }
}
