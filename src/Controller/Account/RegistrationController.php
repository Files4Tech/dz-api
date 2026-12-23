<?php

namespace App\Controller\Account;

use App\Entity\Account\User;
use App\Form\Account\RegistrationFormType;
use App\Repository\Account\UserRepository;
use App\Service\Account\RegistrationMailer;
use App\Service\Admin\AdminNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The registration of a new member.
 *
 * A new member is logged in at once, but cannot use the API services before the
 * email address is confirmed: the site shows a banner (templates/partials/_verify_banner.html.twig)
 * and App\Controller\Account\AccountController refuses to create a token.
 */
#[Route('/register')]
final class RegistrationController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RegistrationMailer $registrationMailer,
        private readonly AdminNotifier $adminNotifier,
        #[Target('registration_form')]
        private readonly RateLimiterFactoryInterface $registrationFormLimiter,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Route('', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request, UserPasswordHasherInterface $passwordHasher, Security $security): Response
    {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute($this->isGranted('ROLE_ADMIN') ? 'admin' : 'app_account');
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // A filled honeypot means a bot: it gets a normal answer, and nothing is saved or sent.
            if ('' !== (string) $form->get('website')->getData()) {
                return $this->redirectToRoute('app_home');
            }

            if (!$this->registrationFormLimiter->create($request->getClientIp())->consume()->isAccepted()) {
                $this->addFlash('registration_error', 'registration.too_many_requests');

                return $this->redirectToRoute('app_register');
            }

            // This form never creates an administrator: the form has no roles field, and the
            // roles are set here too. An administrator is created with app:account:create-admin.
            $user
                ->setRoles([])
                ->setLocale($request->getLocale())
                ->setPassword($passwordHasher->hashPassword($user, (string) $form->get('plainPassword')->getData()));
            $this->entityManager->persist($user);
            $this->entityManager->flush();
            $this->registrationMailer->sendConfirmation($user, $request->getLocale());
            $this->adminNotifier->notifyNewUser($user);

            $security->login($user, 'form_login', 'main');

            return $this->redirectToRoute('app_account');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/verify/{id<\d+>}/{hash<[a-f0-9]{64}>}', name: 'app_register_verify', methods: ['GET'])]
    public function verify(Request $request, int $id, string $hash, UriSigner $uriSigner, UserRepository $userRepository): Response
    {
        $user = $userRepository->find($id);
        if (!$uriSigner->checkRequest($request) || null === $user || !hash_equals(RegistrationMailer::hash((string) $user->getEmail()), $hash)) {
            return $this->render('registration/invalid_link.html.twig', response: new Response(status: Response::HTTP_NOT_FOUND));
        }

        $user->markAsVerified($this->clock->now());
        $this->entityManager->flush();
        $this->addFlash('success', 'registration.verified');

        // The link can be opened in a browser where the member is not logged in.
        return $this->redirectToRoute(null !== $this->getUser() ? 'app_account' : 'app_login');
    }

    /**
     * The button of the banner: sends the confirmation email again to the logged-in member.
     */
    #[Route('/resend', name: 'app_register_resend', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function resend(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('resend_verification', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        if ($user->isVerified()) {
            return $this->redirectToRoute('app_account');
        }

        if ($this->registrationFormLimiter->create($request->getClientIp())->consume()->isAccepted()) {
            $this->registrationMailer->sendConfirmation($user, $request->getLocale());
            $this->addFlash('verify_banner', 'registration.banner.sent');
        } else {
            $this->addFlash('verify_banner', 'registration.too_many_requests');
        }

        return $this->redirect($this->safeReferer($request));
    }

    /**
     * Back to the page of the banner, on this site only.
     */
    private function safeReferer(Request $request): string
    {
        $referer = (string) $request->headers->get('referer');

        return str_starts_with($referer, $request->getSchemeAndHttpHost().'/') ? $referer : $this->generateUrl('app_home');
    }
}
