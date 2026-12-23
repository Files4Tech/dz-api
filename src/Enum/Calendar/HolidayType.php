<?php

namespace App\Enum\Calendar;

enum HolidayType: string
{
    case National = 'national';
    case Religious = 'religious';
    // A day off declared once by the government, for example on an election day.
    case Exceptional = 'exceptional';
}
