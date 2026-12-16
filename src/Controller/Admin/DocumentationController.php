<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Serves the technical documentation of doc/ (static HTML and CSS) to the administrators,
 * as it is: the pages keep their relative links, for example assets/style.css.
 * In the HTML pages, %DEFAULT_URI% becomes the URL of the site, so the domain is written
 * only in .env.local.
 */
#[IsGranted('ROLE_ADMIN')]
final class DocumentationController extends AbstractController
{
    private const CONTENT_TYPES = [
        'html' => 'text/html; charset=UTF-8',
        'css' => 'text/css; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
    ];

    public function __construct(
        #[Autowire('%kernel.project_dir%/doc')]
        private readonly string $directory,
        #[Autowire(env: 'DEFAULT_URI')]
        private readonly string $defaultUri,
    ) {
    }

    #[AdminRoute('/documentation/{path}', name: 'documentation', options: ['requirements' => ['path' => '[A-Za-z0-9_/.-]+'], 'defaults' => ['path' => 'index.html'], 'methods' => ['GET']])]
    public function show(string $path): Response
    {
        $directory = realpath($this->directory);
        $file = realpath($this->directory.'/'.$path);
        $type = self::CONTENT_TYPES[strtolower(pathinfo($path, \PATHINFO_EXTENSION))] ?? null;
        if (false === $directory || false === $file || null === $type || !is_file($file) || !str_starts_with($file, $directory.\DIRECTORY_SEPARATOR)) {
            throw $this->createNotFoundException();
        }

        $content = (string) file_get_contents($file);
        if ('html' === strtolower(pathinfo($path, \PATHINFO_EXTENSION))) {
            $content = str_replace('%DEFAULT_URI%', htmlspecialchars(rtrim($this->defaultUri, '/')), $content);
        }

        return new Response($content, 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
