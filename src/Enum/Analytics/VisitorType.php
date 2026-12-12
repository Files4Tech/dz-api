<?php

namespace App\Enum\Analytics;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum VisitorType: string implements TranslatableInterface
{
    case Human = 'human';
    /** Googlebot, Bingbot... */
    case SearchEngine = 'search_engine';
    /** GPTBot, ClaudeBot... */
    case AiBot = 'ai_bot';
    /** Every other program: link previews, SEO tools, monitoring, scripts, or no User-Agent at all. */
    case Bot = 'bot';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('admin.page_visit.visitor_types.'.$this->value, locale: $locale);
    }
}
