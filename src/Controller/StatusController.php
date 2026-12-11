<?php

namespace App\Controller;

use App\Service\Api\ApiStatus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StatusController extends AbstractController
{
    /**
     * The status code 503 lets a monitoring service watch this page.
     */
    #[Route('/status', name: 'app_status', methods: ['GET'])]
    public function index(ApiStatus $apiStatus): Response
    {
        $status = $apiStatus->check();

        return $this->render('status/index.html.twig', ['status' => $status, 'days' => ApiStatus::DAYS], new Response(
            status: $status['working'] ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE,
        ));
    }
}
