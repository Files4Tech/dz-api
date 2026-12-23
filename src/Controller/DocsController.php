<?php

namespace App\Controller;

use App\Entity\Account\User;
use App\Repository\Api\ApiServiceRepository;
use App\Repository\Api\ApiTokenRepository;
use App\Repository\Docs\ChangelogVersionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Environment;

#[Route('/docs')]
final class DocsController extends AbstractController
{
    public function __construct(
        private readonly ApiServiceRepository $serviceRepository,
        private readonly ApiTokenRepository $tokenRepository,
        private readonly Environment $twig,
    ) {
    }

    #[Route('', name: 'app_docs', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('docs/index.html.twig', [
            'services' => $this->serviceRepository->findActive(),
        ]);
    }

    // Before app_docs_service, which would take "authentication" for the slug of a service.
    #[Route('/authentication', name: 'app_docs_authentication', methods: ['GET'], priority: 1)]
    public function authentication(): Response
    {
        return $this->render('docs/authentication.html.twig', [
            'services' => $this->serviceRepository->findActive(),
        ]);
    }

    // Only the administrators see the changelog for now. They edit the versions in the back office.
    #[Route('/changelog', name: 'app_docs_changelog', methods: ['GET'], priority: 1)]
    #[IsGranted('ROLE_ADMIN')]
    public function changelog(ChangelogVersionRepository $versionRepository): Response
    {
        return $this->render('docs/changelog.html.twig', [
            'services' => $this->serviceRepository->findActive(),
            'versions' => $versionRepository->findNewestFirst(),
        ]);
    }

    #[Route('/{slug}', name: 'app_docs_service', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function show(string $slug): Response
    {
        $service = $this->serviceRepository->findActiveBySlug($slug);
        // A service created in the back office has no page until a developer writes its template.
        if (null === $service || !$this->twig->getLoader()->exists($service->getTemplate())) {
            throw $this->createNotFoundException(\sprintf('No documented API service "%s".', $slug));
        }

        $user = $this->getUser();

        return $this->render($service->getTemplate(), [
            'services' => $this->serviceRepository->findActive(),
            'service' => $service,
            // The page tells a member whether they have a token for this service.
            'token' => $user instanceof User ? $this->tokenRepository->findOneBy(['user' => $user, 'service' => $service]) : null,
        ]);
    }
}
