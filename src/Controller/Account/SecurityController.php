<?php

namespace App\Controller\Account;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // A member logged in by the "remember me" cookie comes here from a page that asks for
        // the password again (IS_AUTHENTICATED_FULLY): the form must be shown.
        if (null !== $this->getUser() && !$this->isGranted('IS_REMEMBERED')) {
            return $this->redirectToRoute($this->isGranted('ROLE_ADMIN') ? 'admin' : 'app_account');
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    /**
     * The route app_login_check is declared in config/routes.yaml.
     */
    public function loginCheck(): never
    {
        throw new \LogicException('The form_login authenticator of the firewall handles this request.');
    }
}
