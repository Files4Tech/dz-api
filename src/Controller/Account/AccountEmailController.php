<?php

namespace App\Controller\Account;

use App\Entity\Account\User;
use App\Form\Account\ChangeEmailFormType;
use App\Repository\Account\UserRepository;
use App\Service\Account\RegistrationMailer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The change of the email address of a member.
 *
 * The new address waits in User::$pendingEmail until the member clicks the link sent to
 * it. Before this click, the account keeps its address and its confirmation date: the
 * purge of the unconfirmed accounts (app:analytics:purge-traces) never deletes it.
 */
#[Route('/account/email')]
final class AccountEmailController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly RegistrationMailer $registrationMailer,
        #[Target('registration_form')]
        private readonly RateLimiterFactoryInterface $registrationFormLimiter,
    ) {
    }

    #[Route('', name: 'app_account_email', methods: ['GET', 'POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function change(Request $request, #[CurrentUser] User $user, TranslatorInterface $translator): Response
    {
        $form = $this->createForm(ChangeEmailFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $newEmail = mb_strtolower(trim((string) $form->get('newEmail')->getData()));

            if ($newEmail === mb_strtolower((string) $user->getEmail())) {
                $form->get('newEmail')->addError(new FormError($translator->trans('account.email.same', domain: 'validators')));
            } elseif (null !== $this->userRepository->findOneBy(['email' => $newEmail])) {
                $form->get('newEmail')->addError(new FormError($translator->trans('registration.email_taken', domain: 'validators')));
            } elseif (!$this->registrationFormLimiter->create($request->getClientIp())->consume()->isAccepted()) {
                $form->addError(new FormError($translator->trans('registration.too_many_requests')));
            } else {
                $user->setPendingEmail($newEmail);
                $this->entityManager->flush();
                $this->registrationMailer->sendEmailChangeConfirmation($user, $request->getLocale());
                $this->addFlash('success', 'account.email.sent');

                return $this->redirectToRoute('app_account');
            }
        }

        return $this->render('account/email.html.twig', [
            'emailForm' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/cancel', name: 'app_account_email_cancel', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function cancel(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('cancel_email_change', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $user->setPendingEmail(null);
        $this->entityManager->flush();
        $this->addFlash('success', 'account.email.cancelled');

        return $this->redirectToRoute('app_account');
    }

    /**
     * The link of the email sent to the new address. It can be opened in a browser where
     * the member is not logged in.
     */
    #[Route('/confirm/{id<\d+>}/{hash<[a-f0-9]{64}>}', name: 'app_account_email_confirm', methods: ['GET'])]
    public function confirm(Request $request, int $id, string $hash, UriSigner $uriSigner, ClockInterface $clock, Security $security): Response
    {
        $user = $this->userRepository->find($id);
        $newEmail = $user?->getPendingEmail();
        if (!$uriSigner->checkRequest($request) || null === $newEmail || !hash_equals(RegistrationMailer::hash($newEmail), $hash)) {
            return $this->render('registration/invalid_link.html.twig', ['text' => 'account.email.invalid_link'], new Response(status: Response::HTTP_NOT_FOUND));
        }

        // Another account can take the address between the request and the click.
        if (null !== $this->userRepository->findOneBy(['email' => $newEmail])) {
            $user->setPendingEmail(null);
            $this->entityManager->flush();

            return $this->render('registration/invalid_link.html.twig', ['text' => 'account.email.taken_meanwhile'], new Response(status: Response::HTTP_CONFLICT));
        }

        $oldEmail = (string) $user->getEmail();
        $loggedIn = $this->getUser() instanceof User && $this->getUser()->getId() === $user->getId();
        $user->confirmPendingEmail($clock->now());
        $this->entityManager->flush();
        $this->registrationMailer->sendEmailChangedNotice($user, $oldEmail, $request->getLocale());
        $this->addFlash('success', 'account.email.changed');

        if (!$loggedIn) {
            return $this->redirectToRoute('app_login');
        }

        // The email is the identifier of the session: without a new login, Symfony would log the member out.
        $security->login($user, 'form_login', 'main');

        return $this->redirectToRoute('app_account');
    }
}
