<?php

namespace App\Enum\Calendar;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The value is the "code" field of the API: do not change it.
 */
enum SchoolHolidayType: string implements TranslatableInterface
{
    case Autumn = 'autumn';
    case Winter = 'winter';
    case Spring = 'spring';
    case Summer = 'summer';

    /**
     * @return array{fr: string, en: string, ar: string}
     */
    public function names(): array
    {
        return match ($this) {
            self::Autumn => ['fr' => "Vacances d'automne", 'en' => 'Autumn holidays', 'ar' => 'عطلة الخريف'],
            self::Winter => ['fr' => "Vacances d'hiver", 'en' => 'Winter holidays', 'ar' => 'عطلة الشتاء'],
            self::Spring => ['fr' => 'Vacances de printemps', 'en' => 'Spring holidays', 'ar' => 'عطلة الربيع'],
            self::Summer => ['fr' => "Vacances d'été", 'en' => 'Summer holidays', 'ar' => 'العطلة الصيفية'],
        };
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        $names = $this->names();

        return $names[$locale ?? $translator->getLocale()] ?? $names['fr'];
    }
}
