<?php

namespace App\Controller;

use App\Form\Newsletter\NewsletterSubscriptionType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        $newsletterForm = $this->createForm(NewsletterSubscriptionType::class, options: [
            'action' => $this->generateUrl('app_newsletter_subscribe'),
        ]);

        return $this->render('home/index.html.twig', ['newsletter_form' => $newsletterForm]);
    }
}
