<?php

namespace App\Enum\Analytics;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum DeviceType: string implements TranslatableInterface
{
    case Desktop = 'desktop';
    case Mobile = 'mobile';
    case Tablet = 'tablet';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('admin.page_visit.devices.'.$this->value, locale: $locale);
    }
}
