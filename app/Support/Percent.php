<?php

namespace App\Support;

class Percent
{
    /**
     * Метод наибольшего остатка.
     * $counts — [ключ => количество] в порядке позиций вариантов.
     * Сначала каждому даём floor(процента), затем недостающие до 100 единицы
     * раздаём вариантам с наибольшей дробной частью; при равных остатках — тому,
     * кто раньше по порядку (сортировка в PHP 8 стабильная).
     */
    public static function largestRemainder(array $counts, int $total): array
    {
        if ($total <= 0) {
            return array_map(fn () => 0, $counts);
        }

        $result = [];
        $remainders = [];
        foreach ($counts as $key => $count) {
            $exact = $count * 100 / $total;
            $result[$key] = (int) floor($exact);
            $remainders[$key] = $exact - $result[$key];
        }

        $left = 100 - array_sum($result);
        arsort($remainders); // стабильная: равные остатки сохраняют исходный порядок
        foreach (array_keys($remainders) as $key) {
            if ($left <= 0) {
                break;
            }
            $result[$key]++;
            $left--;
        }

        return $result;
    }
}
