<?php

namespace App\Controller\Account;

use App\Entity\Account\User;
use App\Repository\Account\UserRepository;
use App\Service\Account\PersonalData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedJsonResponse;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The member downloads a copy of the personal data, or deletes the account.
 */
final class PersonalDataController extends AbstractController
{
    public function __construct(
        private readonly PersonalData $personalData,
    ) {
    }

    #[Route('/account/data', name: 'app_account_data', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function download(#[CurrentUser] User $user): StreamedJsonResponse
    {
        return new StreamedJsonResponse($this->personalData->export($user), headers: [
            'Content-Disposition' => 'attachment; filename=dz-api-data.json',
            'Cache-Control' => 'private, no-store',
        ], encodingOptions: \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
    }

    #[Route('/account/delete', name: 'app_account_delete', methods: ['GET', 'POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function delete(#[CurrentUser] User $user, Request $request, UserPasswordHasherInterface $passwordHasher, UserRepository $users, Security $security): Response
    {
        // Without an administrator, nobody could open the back office.
        $isLastAdmin = \in_array('ROLE_ADMIN', $user->getRoles(), true) && $users->countAdmins() < 2;

        if ($request->isMethod('POST') && !$isLastAdmin) {
            if (!$this->isCsrfTokenValid('account_delete', $request->getPayload()->getString('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            if ($passwordHasher->isPasswordValid($user, $request->getPayload()->getString('password'))) {
                $this->personalData->delete($user);
                $security->logout(false);

                return $this->redirectToRoute('app_account_deleted');
            }

            $this->addFlash('error', 'account.two_factor.wrong_password');

            return $this->redirectToRoute('app_account_delete');
        }

        return $this->render('account/delete.html.twig', ['is_last_admin' => $isLastAdmin]);
    }

    #[Route('/account/deleted', name: 'app_account_deleted', methods: ['GET'])]
    public function deleted(): Response
    {
        return $this->render('account/deleted.html.twig');
    }
}
