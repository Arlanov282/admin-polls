<?php

namespace App\Console\Commands;

use App\Services\PollScheduleService;
use Illuminate\Console\Command;

/** php artisan polls:schedule — автозакрытие и автопубликация (вариант 7, G) */
class AutoSchedulePolls extends Command
{
    protected $signature = 'polls:schedule';

    protected $description = 'Закрыть опросы с истёкшим периодом и опубликовать черновики с автопубликацией';

    public function handle(PollScheduleService $schedule): int
    {
        $result = $schedule->run();
        $this->info("Закрыто: {$result['closed']}, опубликовано: {$result['published']}");

        return self::SUCCESS;
    }
}
