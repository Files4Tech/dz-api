<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The legal notice and the privacy policy. The facts about the publisher and the
 * host are the app.legal parameter of config/services.yaml.
 */
final class LegalController extends AbstractController
{
    /**
     * @param array<string, string> $legal
     */
    public function __construct(
        #[Autowire(param: 'app.legal')]
        private readonly array $legal,
    ) {
    }

    #[Route('/legal-notice', name: 'app_legal_notice', methods: ['GET'])]
    public function notice(): Response
    {
        return $this->render('legal/notice.html.twig', ['legal' => $this->legal]);
    }

    #[Route('/privacy', name: 'app_privacy', methods: ['GET'])]
    public function privacy(): Response
    {
        return $this->render('legal/privacy.html.twig', ['legal' => $this->legal]);
    }
}
