<?php

namespace App\Console\Commands;

use App\Models\Poll;
use App\Models\ShortLink;
use App\Services\PollSubmissionService;
use App\Services\ShortLinkGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** php artisan polls:fake-responses {poll} {count} — корректные случайные прохождения для проверки экспорта/статистики */
class FakeResponses extends Command
{
    protected $signature = 'polls:fake-responses {poll} {count}';

    protected $description = 'Сгенерировать случайные корректные прохождения опроса';

    public function handle(PollSubmissionService $submissions, ShortLinkGenerator $generator): int
    {
        $poll = Poll::find($this->argument('poll'));
        $count = (int) $this->argument('count');
        if (! $poll || $count < 1) {
            $this->error('Опрос не найден или count < 1.');

            return self::FAILURE;
        }

        $questions = $poll->questions()->with('options')->get();
        $link = $poll->shortLinks()->first() ?? $generator->create($poll, ['name' => 'Тестовые ответы']);
        $texts = ['Всё отлично', 'Нужно больше практики', 'Сложно, но интересно', 'Без комментариев', 'Хотелось бы больше примеров'];

        $bar = $this->output->createProgressBar($count);
        $batch = 1000;

        for ($done = 0; $done < $count; $done += $batch) {
            $size = min($batch, $count - $done);

            DB::transaction(function () use ($size, $poll, $link, $questions, $texts, $submissions, $bar) {
                $rows = [];
                for ($i = 0; $i < $size; $i++) {
                    $submitted = now()->subMinutes(random_int(0, 60 * 24 * 30));
                    $duration = random_int(5, 600);
                    $responseId = DB::table('responses')->insertGetId([
                        'poll_id' => $poll->id,
                        'short_link_id' => $link->id,
                        'ip' => '10.0.'.random_int(0, 255).'.'.random_int(1, 254),
                        'user_agent' => 'FakeResponses/1.0',
                        'started_at' => $submitted->copy()->subSeconds($duration),
                        'submitted_at' => $submitted,
                        'duration_seconds' => $duration,
                        'is_suspicious' => $duration < config('polls.seconds_per_question') * $questions->count(),
                        'is_excluded' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $answers = [];
                    foreach ($questions as $q) {
                        if (! $q->is_required && random_int(0, 4) === 0) {
                            continue; // иногда пропускаем необязательный вопрос
                        }
                        $ids = $q->options->pluck('id')->all();
                        $answers[$q->id] = match ($q->type) {
                            'single' => $ids[array_rand($ids)],
                            'multiple' => (array) array_rand(array_flip($ids), random_int($q->min_choices, $q->max_choices)),
                            'scale' => random_int(1, $q->scale_max),
                            'text' => $texts[array_rand($texts)],
                        };
                    }
                    array_push($rows, ...$submissions->buildAnswerRows($responseId, $questions, $answers));
                    $bar->advance();
                }
                foreach (array_chunk($rows, 2000) as $chunk) {
                    DB::table('answers')->insert($chunk);
                }
            });
        }

        ShortLink::whereKey($link->id)->increment('completions_count', $count);
        $bar->finish();
        $this->newLine();
        $this->info("Создано прохождений: {$count} (ссылка {$link->code}).");

        return self::SUCCESS;
    }
}
