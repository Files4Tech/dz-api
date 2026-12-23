<?php

namespace App\Twig;

use App\Service\Analytics\SiteCounters;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

final readonly class AnalyticsExtension
{
    public function __construct(
        private SiteCounters $counters,
    ) {
    }

    /**
     * @return array{total: int, today: int, online: int}|null
     */
    #[AsTwigFunction('site_visits')]
    public function siteVisits(): ?array
    {
        return $this->counters->getVisits();
    }

    /** The downloads of one tool, for example tool_downloads('/tools/svg-maps/'). */
    #[AsTwigFunction('tool_downloads')]
    public function toolDownloads(string $prefix): ?int
    {
        return $this->counters->getDownloads($prefix);
    }

    /** 128450 becomes "128 450" in French and in Arabic, "128,450" in English. */
    #[AsTwigFilter('count_format')]
    public function countFormat(int $number, string $locale): string
    {
        return number_format($number, 0, '', 'en' === $locale ? ',' : "\u{202F}");
    }
}
