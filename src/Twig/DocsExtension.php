<?php

namespace App\Twig;

use App\Service\Docs\SiteVersion;
use Twig\Attribute\AsTwigFunction;

final readonly class DocsExtension
{
    public function __construct(
        private SiteVersion $siteVersion,
    ) {
    }

    /** The highest version of the changelog, for example "1.3.0", or null without a version. */
    #[AsTwigFunction('site_version')]
    public function siteVersion(): ?string
    {
        return $this->siteVersion->getLatest();
    }
}
