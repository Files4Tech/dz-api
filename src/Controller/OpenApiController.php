<?php

namespace App\Controller;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\OpenApi\Model\Server;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * The OpenAPI file that the developers download, for Postman, Insomnia, Bruno or a client
 * generator. Swagger UI (/api/docs) and /api/docs.jsonopenapi stay for the administrators (security.yaml).
 */
final class OpenApiController extends AbstractController
{
    #[Route('/docs/openapi.json', name: 'app_docs_openapi', methods: ['GET'])]
    public function download(OpenApiFactoryInterface $openApiFactory, NormalizerInterface $normalizer, Request $request): JsonResponse
    {
        // The tools call the URL of the server: the default one, "/", works in a browser only.
        $openApi = $openApiFactory()->withServers([new Server($request->getSchemeAndHttpHost())]);

        $response = new JsonResponse($normalizer->normalize($openApi, 'json'));
        $response->setEncodingOptions(\JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
        $response->headers->set('Content-Disposition', 'attachment; filename=dz-api-openapi.json');

        return $response;
    }
}
