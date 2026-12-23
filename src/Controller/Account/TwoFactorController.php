<?php

namespace App\Controller\Account;

use App\Entity\Account\User;
use App\Service\Account\BackupCodes;
use Doctrine\ORM\EntityManagerInterface;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The two-factor authentication of the account, with an authenticator app (TOTP).
 *
 * To turn it on, the member scans a QR code, then types a code of the app: the secret is
 * saved only when the code is right, so a member cannot lock the account with a wrong
 * scan. To turn it off, or to get new backup codes, the member types the password.
 */
#[Route('/account/two-factor')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class TwoFactorController extends AbstractController
{
    /** The secret shown in the QR code, until the member confirms it with a code. */
    private const PENDING_SECRET = '_two_factor_pending_secret';

    public function __construct(
        private readonly TotpAuthenticatorInterface $totpAuthenticator,
        private readonly EntityManagerInterface $entityManager,
        #[Target('two_factor_code')]
        private readonly RateLimiterFactoryInterface $twoFactorCodeLimiter,
        private readonly BackupCodes $backupCodes,
    ) {
    }

    #[Route('', name: 'app_account_two_factor', methods: ['GET'])]
    public function show(#[CurrentUser] User $user, Request $request): Response
    {
        if ($user->isTotpAuthenticationEnabled()) {
            return $this->render('account/two_factor.html.twig');
        }

        // The same secret after a wrong code: the member does not scan again.
        $session = $request->getSession();
        $secret = $session->get(self::PENDING_SECRET);
        if (!\is_string($secret)) {
            $secret = $this->totpAuthenticator->generateSecret();
            $session->set(self::PENDING_SECRET, $secret);
        }

        // The user is not saved in this request: the secret is set to build the QR code only.
        $user->setTotpSecret($secret);
        $uri = $this->totpAuthenticator->getQRContent($user);
        $user->setTotpSecret(null);

        return $this->render('account/two_factor.html.twig', [
            'qr_code' => (new SvgWriter())->write(new QrCode($uri, size: 220, margin: 0))->getDataUri(),
            'secret' => $secret,
        ]);
    }

    #[Route('/enable', name: 'app_account_two_factor_enable', methods: ['POST'])]
    public function enable(#[CurrentUser] User $user, Request $request): RedirectResponse
    {
        $this->checkCsrfToken($request, 'two_factor_enable');
        $secret = $request->getSession()->get(self::PENDING_SECRET);
        if ($user->isTotpAuthenticationEnabled() || !\is_string($secret)) {
            return $this->redirectToRoute('app_account_two_factor');
        }

        if (!$this->twoFactorCodeLimiter->create((string) $user->getId())->consume()->isAccepted()) {
            $this->addFlash('error', 'account.two_factor.too_many');

            return $this->redirectToRoute('app_account_two_factor');
        }

        $user->setTotpSecret($secret);
        if (!$this->totpAuthenticator->checkCode($user, str_replace(' ', '', $request->getPayload()->getString('code')))) {
            $user->setTotpSecret(null);
            $this->addFlash('error', 'account.two_factor.invalid_code');

            return $this->redirectToRoute('app_account_two_factor');
        }

        $codes = $this->backupCodes->renew($user);
        $this->entityManager->flush();
        $request->getSession()->remove(self::PENDING_SECRET);
        $this->twoFactorCodeLimiter->create((string) $user->getId())->reset();
        $this->addFlash('success', 'account.two_factor.enabled');
        // The codes are shown once, on the next page: only their hashes are stored.
        $this->addFlash('backup_codes', $codes);

        return $this->redirectToRoute('app_account_two_factor');
    }

    #[Route('/backup-codes', name: 'app_account_two_factor_backup_codes', methods: ['POST'])]
    public function renewBackupCodes(#[CurrentUser] User $user, Request $request, UserPasswordHasherInterface $passwordHasher): RedirectResponse
    {
        $this->checkCsrfToken($request, 'two_factor_backup_codes');
        if (!$user->isTotpAuthenticationEnabled()) {
            return $this->redirectToRoute('app_account_two_factor');
        }

        if (!$passwordHasher->isPasswordValid($user, $request->getPayload()->getString('password'))) {
            $this->addFlash('error', 'account.two_factor.wrong_password');

            return $this->redirectToRoute('app_account_two_factor');
        }

        $codes = $this->backupCodes->renew($user);
        $this->entityManager->flush();
        $this->addFlash('backup_codes', $codes);

        return $this->redirectToRoute('app_account_two_factor');
    }

    #[Route('/disable', name: 'app_account_two_factor_disable', methods: ['POST'])]
    public function disable(#[CurrentUser] User $user, Request $request, UserPasswordHasherInterface $passwordHasher): RedirectResponse
    {
        $this->checkCsrfToken($request, 'two_factor_disable');
        if (!$passwordHasher->isPasswordValid($user, $request->getPayload()->getString('password'))) {
            $this->addFlash('error', 'account.two_factor.wrong_password');

            return $this->redirectToRoute('app_account_two_factor');
        }

        $user->setTotpSecret(null);
        $this->entityManager->flush();
        $this->addFlash('settings', 'account.two_factor.disabled');

        return $this->redirectToRoute('app_account');
    }

    private function checkCsrfToken(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }
}
