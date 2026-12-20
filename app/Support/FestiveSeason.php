<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Festive look for the public site: on from 15 December to 15 January
 * (both days included) every year, by the date in Rwanda.
 */
final class FestiveSeason
{
    /** Month and day as a number: 1215 is 15 December, 115 is 15 January. */
    private const STARTS = 1215;

    private const ENDS = 115;

    private const TIMEZONE = 'Africa/Kigali';

    public static function isActive(?CarbonInterface $at = null): bool
    {
        $day = (int) self::local($at)->format('nd');

        return $day >= self::STARTS || $day <= self::ENDS;
    }

    public static function greeting(string $company, ?CarbonInterface $at = null): string
    {
        $wish = self::local($at)->month === 12
            ? 'Merry Christmas and a Happy New Year'
            : 'Happy New Year';

        return $wish.' from '.$company;
    }

    /** Names the season by the year it began, so a closed greeting returns next December. */
    public static function key(?CarbonInterface $at = null): string
    {
        $date = self::local($at);

        return (string) ($date->month === 12 ? $date->year : $date->year - 1);
    }

    private static function local(?CarbonInterface $at): CarbonImmutable
    {
        return CarbonImmutable::instance($at ?? now())->setTimezone(self::TIMEZONE);
    }
}
