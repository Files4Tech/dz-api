<?php

namespace App\Controller;

use App\Service\Tools\WilayaMap;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The Tools pages: what the site offers besides the APIs, such as files to download.
 */
#[Route('/tools')]
final class ToolsController extends AbstractController
{
    public function __construct(
        private readonly WilayaMap $wilayaMap,
    ) {
    }

    #[Route('', name: 'app_tools', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('tools/index.html.twig', [
            'wilaya_map' => $this->wilayaMap->getMetadata(),
        ]);
    }

    #[Route('/wilaya-map', name: 'app_tools_wilaya_map', methods: ['GET'])]
    public function wilayaMap(): Response
    {
        return $this->render('tools/wilaya_map.html.twig', [
            'wilaya_map' => $this->wilayaMap->getMetadata(),
        ]);
    }

    #[Route('/wilaya-map/'.WilayaMap::FILENAME, name: 'app_tools_wilaya_map_download', methods: ['GET'])]
    public function downloadWilayaMap(): BinaryFileResponse
    {
        if (!$this->wilayaMap->exists()) {
            throw $this->createNotFoundException('The map of the wilayas is not generated yet.');
        }

        $response = new BinaryFileResponse($this->wilayaMap->getPath(), headers: ['Content-Type' => 'application/geo+json']);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, WilayaMap::FILENAME);

        return $response;
    }
}
