<?php

namespace App\Twig;

use Twig\Attribute\AsTwigFilter;

final class NewsletterExtension
{
    /**
     * Turns plain text into HTML paragraphs, with links for the URLs. The text is escaped:
     * the administrator writes text, not HTML.
     */
    #[AsTwigFilter('text_to_html', isSafe: ['html'])]
    public function textToHtml(string $text): string
    {
        $html = '';
        foreach (preg_split('/\R{2,}/', trim($text)) ?: [] as $paragraph) {
            $escaped = htmlspecialchars(trim($paragraph), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
            $linked = preg_replace('#\bhttps?://[^\s<]+[^\s<.,;:!?)\]]#u', '<a href="$0" style="color:#0b8a50;">$0</a>', $escaped);
            $html .= '<p style="margin:0 0 16px;">'.nl2br((string) $linked, false).'</p>';
        }

        return $html;
    }
}
