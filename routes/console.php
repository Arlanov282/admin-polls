<?php

use Illuminate\Support\Facades\Schedule;

// Вариант 7, функция G: ежеминутно закрываем/публикуем опросы по расписанию.
// Локально планировщик запускается командой: php artisan schedule:work
Schedule::command('polls:schedule')->everyMinute()->withoutOverlapping();
