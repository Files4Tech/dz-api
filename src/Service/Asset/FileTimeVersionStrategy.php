<?php

namespace App\Service\Asset;

use Symfony\Component\Asset\VersionStrategy\VersionStrategyInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Adds the date of the file to the URL of each asset: /css/app.css?v=1765440000. The
 * browsers keep these URLs for a year (public/.htaccess), and a changed file has a new URL.
 */
final readonly class FileTimeVersionStrategy implements VersionStrategyInterface
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public')]
        private string $publicDirectory,
    ) {
    }

    public function getVersion(string $path): string
    {
        $file = $this->publicDirectory.'/'.ltrim($path, '/');

        return is_file($file) ? (string) filemtime($file) : '';
    }

    public function applyVersion(string $path): string
    {
        $version = $this->getVersion($path);

        return '' === $version ? $path : $path.'?v='.$version;
    }
}
