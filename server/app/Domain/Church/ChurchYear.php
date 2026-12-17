<?php

namespace App\Domain\Church;

use App\Models\Church;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The seasons of the Western church year and their colours (owner 2026-12-13: free, a switch for each church, off by
 * default). With the switch on, the app's accent follows the season: purple for Advent and Lent, gold (for white and
 * gold) at Christmas, Epiphany, Easter, Trinity Sunday and Christ the King, red for Holy Week and Pentecost, green for
 * Ordinary Time. Easter is the Western (Gregorian) date. The theme keeps every colour readable in light and dark.
 */
final class ChurchYear
{
    public const COLOURS = ['purple' => '#5B2A86', 'gold' => '#C9A227', 'red' => '#B91C1C', 'green' => '#2E7D32'];

    /** @return array{key: string, name: string, colour: string} */
    public static function season(CarbonInterface $day): array
    {
        $d = CarbonImmutable::create($day->year, $day->month, $day->day);
        $easter = self::easter($d->year);
        $advent = self::adventSunday($d->year);
        [$key, $name, $colour] = match (true) {
            $d->month === 1 && $d->day <= 6 => $d->day === 6 ? ['epiphany', 'Epiphany', 'gold'] : ['christmas', 'Christmas', 'gold'],
            $d->gte($easter->subDays(46)) && $d->lt($easter->subDays(7)) => ['lent', 'Lent', 'purple'],
            $d->gte($easter->subDays(7)) && $d->lt($easter) => ['holy_week', 'Holy Week', 'red'],
            $d->gte($easter) && $d->lt($easter->addDays(49)) => ['easter', 'Easter', 'gold'],
            $d->eq($easter->addDays(49)) => ['pentecost', 'Pentecost', 'red'],
            $d->eq($easter->addDays(56)) => ['trinity', 'Trinity Sunday', 'gold'],
            $d->eq($advent->subDays(7)) => ['christ_the_king', 'Christ the King', 'gold'],
            $d->gte($advent) && $d->lt(CarbonImmutable::create($d->year, 12, 25)) => ['advent', 'Advent', 'purple'],
            $d->gte(CarbonImmutable::create($d->year, 12, 25)) => ['christmas', 'Christmas', 'gold'],
            default => ['ordinary', 'Ordinary Time', 'green'],
        };

        return ['key' => $key, 'name' => $name, 'colour' => self::COLOURS[$colour]];
    }

    /** The colour the church's screens use today, and the season when it follows the church year; null = Zoe's own. */
    public static function accent(?Church $church, ?CarbonInterface $now = null): array
    {
        if (! $church) {
            return ['colour' => null, 'season' => null];
        }
        if ($church->church_year) {
            $s = self::season(($now ?? CarbonImmutable::now())->setTimezone($church->timezone ?: config('app.timezone')));

            return ['colour' => $s['colour'], 'season' => $s['name']];
        }

        return ['colour' => $church->colour, 'season' => null];
    }

    /** Western Easter Sunday (the anonymous Gregorian algorithm). */
    public static function easter(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $h = (19 * $a + $b - intdiv($b, 4) - intdiv(8 * $b + 13, 25) + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($year, $month, $day);
    }

    /** The first Sunday of Advent: the fourth Sunday before Christmas Day. */
    public static function adventSunday(int $year): CarbonImmutable
    {
        $christmas = CarbonImmutable::create($year, 12, 25);

        return $christmas->subDays($christmas->dayOfWeek === 0 ? 7 : $christmas->dayOfWeek)->subDays(21);
    }
}
