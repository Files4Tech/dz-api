<?php

namespace App\Service\Calendar;

use App\Enum\Calendar\HolidayType;

/**
 * The public holidays of Algeria (law 63-278 of 26 July 1963, as amended).
 *
 * Religious holidays follow the Hijri calendar: an administrator enters their dates
 * in the back office when the government announces them.
 */
final class AlgerianHolidays
{
    /**
     * @return list<array{code: string, fr: string, en: string, ar: string, type: HolidayType, month?: int, day?: int}>
     */
    public static function definitions(): array
    {
        return [
            ['code' => 'new_year', 'fr' => 'Nouvel An', 'en' => "New Year's Day", 'ar' => 'رأس السنة الميلادية', 'type' => HolidayType::National, 'month' => 1, 'day' => 1],
            ['code' => 'yennayer', 'fr' => 'Yennayer (Nouvel An amazigh)', 'en' => 'Yennayer (Amazigh New Year)', 'ar' => 'يناير (رأس السنة الأمازيغية)', 'type' => HolidayType::National, 'month' => 1, 'day' => 12],
            ['code' => 'labour_day', 'fr' => 'Fête du Travail', 'en' => 'Labour Day', 'ar' => 'عيد العمال', 'type' => HolidayType::National, 'month' => 5, 'day' => 1],
            ['code' => 'independence_day', 'fr' => "Fête de l'Indépendance", 'en' => 'Independence Day', 'ar' => 'عيد الاستقلال', 'type' => HolidayType::National, 'month' => 7, 'day' => 5],
            ['code' => 'revolution_day', 'fr' => 'Anniversaire du déclenchement de la Révolution', 'en' => 'Revolution Day', 'ar' => 'عيد اندلاع الثورة التحريرية', 'type' => HolidayType::National, 'month' => 11, 'day' => 1],
            ['code' => 'islamic_new_year', 'fr' => "Awal Muharram (Nouvel An de l'Hégire)", 'en' => 'Islamic New Year', 'ar' => 'رأس السنة الهجرية', 'type' => HolidayType::Religious],
            ['code' => 'ashura', 'fr' => 'Achoura', 'en' => 'Ashura', 'ar' => 'عاشوراء', 'type' => HolidayType::Religious],
            ['code' => 'mawlid', 'fr' => 'Mawlid Ennabaoui', 'en' => "Prophet's Birthday", 'ar' => 'المولد النبوي الشريف', 'type' => HolidayType::Religious],
            ['code' => 'eid_al_fitr', 'fr' => 'Aïd el-Fitr', 'en' => 'Eid al-Fitr', 'ar' => 'عيد الفطر', 'type' => HolidayType::Religious],
            ['code' => 'eid_al_adha', 'fr' => 'Aïd el-Adha', 'en' => 'Eid al-Adha', 'ar' => 'عيد الأضحى', 'type' => HolidayType::Religious],
        ];
    }
}
