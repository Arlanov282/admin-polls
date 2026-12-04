<?php

namespace App\Support;

class Plural
{
    /** Plural::ru(21, 'ответ', 'ответа', 'ответов') → «21 ответ» */
    public static function ru(int $n, string $one, string $few, string $many): string
    {
        $mod100 = abs($n) % 100;
        $mod10 = $mod100 % 10;

        $word = match (true) {
            $mod100 >= 11 && $mod100 <= 14 => $many,
            $mod10 === 1 => $one,
            $mod10 >= 2 && $mod10 <= 4 => $few,
            default => $many,
        };

        return $n.' '.$word;
    }

    public static function answers(int $n): string
    {
        return self::ru($n, 'ответ', 'ответа', 'ответов');
    }
}
