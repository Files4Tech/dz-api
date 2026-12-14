<?php

namespace App\Service\Calendar;

/**
 * The school holidays that the Ministry of National Education announced. Add each new school year
 * here, so that a new installation has them all.
 *
 * The ministry gives no date for the summer holidays of the pupils: they start after the exams of
 * the third term.
 */
final class AlgerianSchoolHolidays
{
    /**
     * School year => code of App\Enum\Calendar\SchoolHolidayType => last school day, day of the return.
     *
     * @var array<string, array<string, array{string, string}>>
     */
    public const YEARS = [
        // Press release of 3 August 2025: https://news.radioalgerie.dz/fr/node/68833
        '2025-2026' => [
            'autumn' => ['2025-10-28', '2025-11-02'],
            'winter' => ['2025-12-18', '2026-01-04'],
            'spring' => ['2026-03-19', '2026-04-05'],
        ],
        // Press release of 5 October 2026: https://news.radioalgerie.dz/ar/node/95875
        '2026-2027' => [
            'autumn' => ['2026-10-27', '2026-11-02'],
            'winter' => ['2026-12-17', '2027-01-03'],
            'spring' => ['2027-03-18', '2027-04-04'],
        ],
    ];
}
