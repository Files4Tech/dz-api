<?php

namespace App\Service\Api;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The body of every error of the API: {"title": "Not Found", "status": 404, "detail": "..."}.
 *
 * The format follows RFC 9457 (Problem Details for HTTP APIs). The documentation
 * of the errors is templates/docs/authentication.html.twig.
 */
final class ApiProblem
{
    /**
     * @param array<string, string> $headers
     */
    public static function response(int $status, string $detail, array $headers = []): JsonResponse
    {
        return new JsonResponse(
            ['title' => Response::$statusTexts[$status] ?? 'Error', 'status' => $status, 'detail' => $detail],
            $status,
            ['Content-Type' => 'application/problem+json'] + $headers,
        );
    }
}
