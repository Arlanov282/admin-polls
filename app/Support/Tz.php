<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/** Перевод дат между UTC (БД) и часовым поясом варианта */
class Tz
{
    public static function zone(): string
    {
        return config('polls.timezone');
    }

    public static function show(?CarbonInterface $date, string $format = 'd.m.Y H:i'): string
    {
        return $date ? $date->copy()->setTimezone(self::zone())->format($format) : '—';
    }

    /** значение для <input type="datetime-local"> */
    public static function input(?CarbonInterface $date): string
    {
        return $date ? $date->copy()->setTimezone(self::zone())->format('Y-m-d\TH:i') : '';
    }

    /** ввод пользователя (в поясе варианта) → UTC */
    public static function parseLocal(?string $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value, self::zone())->utc();
    }

    /** граница периода «с — по» по датам в поясе варианта → UTC */
    public static function dayStart(?string $date): ?Carbon
    {
        return $date ? Carbon::parse($date, self::zone())->startOfDay()->utc() : null;
    }

    public static function dayEnd(?string $date): ?Carbon
    {
        return $date ? Carbon::parse($date, self::zone())->endOfDay()->utc() : null;
    }
}
