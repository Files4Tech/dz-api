<?php

namespace App\Service\Calendar;

/**
 * The public holidays of Algeria (law 63-278 of 26 July 1963, as amended).
 *
 * The holidays without a month and a day follow the Hijri calendar: an administrator
 * enters their dates in the back office when the government announces them.
 */
final class AlgerianHolidays
{
    /**
     * @return list<array{code: string, fr: string, en: string, ar: string, month?: int, day?: int}>
     */
    public static function definitions(): array
    {
        return [
            ['code' => 'new_year', 'fr' => 'Nouvel An', 'en' => "New Year's Day", 'ar' => 'رأس السنة الميلادية', 'month' => 1, 'day' => 1],
            ['code' => 'yennayer', 'fr' => 'Yennayer (Nouvel An amazigh)', 'en' => 'Yennayer (Amazigh New Year)', 'ar' => 'يناير (رأس السنة الأمازيغية)', 'month' => 1, 'day' => 12],
            ['code' => 'labour_day', 'fr' => 'Fête du Travail', 'en' => 'Labour Day', 'ar' => 'عيد العمال', 'month' => 5, 'day' => 1],
            ['code' => 'independence_day', 'fr' => "Fête de l'Indépendance", 'en' => 'Independence Day', 'ar' => 'عيد الاستقلال', 'month' => 7, 'day' => 5],
            ['code' => 'revolution_day', 'fr' => 'Anniversaire du déclenchement de la Révolution', 'en' => 'Revolution Day', 'ar' => 'عيد اندلاع الثورة التحريرية', 'month' => 11, 'day' => 1],
            ['code' => 'islamic_new_year', 'fr' => "Awal Muharram (Nouvel An de l'Hégire)", 'en' => 'Islamic New Year', 'ar' => 'رأس السنة الهجرية'],
            ['code' => 'ashura', 'fr' => 'Achoura', 'en' => 'Ashura', 'ar' => 'عاشوراء'],
            ['code' => 'mawlid', 'fr' => 'Mawlid Ennabaoui', 'en' => "Prophet's Birthday", 'ar' => 'المولد النبوي الشريف'],
            ['code' => 'eid_al_fitr', 'fr' => 'Aïd el-Fitr', 'en' => 'Eid al-Fitr', 'ar' => 'عيد الفطر'],
            ['code' => 'eid_al_adha', 'fr' => 'Aïd el-Adha', 'en' => 'Eid al-Adha', 'ar' => 'عيد الأضحى'],
        ];
    }
}
