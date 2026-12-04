<?php

namespace App\Services;

use App\Models\Poll;
use App\Support\Percent;
use Illuminate\Support\Facades\DB;

/**
 * Статистика опроса. Число SQL-запросов постоянно (7) и не зависит
 * ни от количества вопросов, ни от количества ответов: всё считается GROUP BY / COUNT.
 */
class PollStatsService
{
    public function build(Poll $poll, ?ResponseFilter $filter = null): array
    {
        $filter ??= new ResponseFilter;
        $questions = $poll->questions()->with('options')->get(); // 2 запроса

        // прохождения опроса без исключённых + фильтры
        $responses = fn () => $filter->apply(
            DB::table('responses')->where('responses.poll_id', $poll->id)->where('responses.is_excluded', false)
        );
        // ответы, соединённые с отфильтрованными прохождениями
        $answers = fn () => $filter->apply(
            DB::table('answers')
                ->join('responses', 'responses.id', '=', 'answers.response_id')
                ->where('responses.poll_id', $poll->id)
                ->where('responses.is_excluded', false)
        );

        $total = $responses()->count();

        $answered = $answers()
            ->select('answers.question_id', DB::raw('COUNT(DISTINCT answers.response_id) AS c'))
            ->groupBy('answers.question_id')
            ->pluck('c', 'question_id');

        $optionCounts = $answers()
            ->whereNotNull('answers.option_id')
            ->select('answers.option_id', DB::raw('COUNT(*) AS c'))
            ->groupBy('answers.option_id')
            ->pluck('c', 'option_id');

        $scaleRows = $answers()
            ->whereNotNull('answers.value_int')
            ->select('answers.question_id', 'answers.value_int', DB::raw('COUNT(*) AS c'))
            ->groupBy('answers.question_id', 'answers.value_int')
            ->get()
            ->groupBy('question_id');

        // 10 последних текстовых ответов на каждый вопрос — оконная функция MySQL 8
        $latestSub = $answers()
            ->whereNotNull('answers.value_text')
            ->select(
                'answers.question_id',
                'answers.value_text',
                DB::raw('ROW_NUMBER() OVER (PARTITION BY answers.question_id ORDER BY responses.submitted_at DESC, answers.id DESC) AS rn')
            );
        $latestTexts = DB::query()->fromSub($latestSub, 't')
            ->where('rn', '<=', 10)
            ->orderBy('question_id')->orderBy('rn')
            ->get()
            ->groupBy('question_id');

        $result = [
            'poll' => [
                'id' => $poll->id,
                'title' => $poll->title,
                'status' => $poll->status,
                'responses_count' => $total,
            ],
            'questions' => [],
        ];

        foreach ($questions as $q) {
            $answeredCount = (int) ($answered[$q->id] ?? 0);
            $item = [
                'id' => $q->id,
                'type' => $q->type,
                'text' => $q->text, // статистика показывает актуальные тексты
                'answered' => $answeredCount,
            ];

            if ($q->type === 'single') {
                $counts = [];
                foreach ($q->options as $o) {
                    $counts[$o->id] = (int) ($optionCounts[$o->id] ?? 0);
                }
                $percents = Percent::largestRemainder($counts, array_sum($counts));
                $item['options'] = $q->options->map(fn ($o) => [
                    'id' => $o->id,
                    'text' => $o->text,
                    'count' => $counts[$o->id],
                    'percent' => $percents[$o->id],
                ])->values()->all();
            } elseif ($q->type === 'multiple') {
                // процент от ответивших на вопрос; сумма может быть больше 100
                $item['options'] = $q->options->map(function ($o) use ($optionCounts, $answeredCount) {
                    $count = (int) ($optionCounts[$o->id] ?? 0);

                    return [
                        'id' => $o->id,
                        'text' => $o->text,
                        'count' => $count,
                        'percent' => $answeredCount ? (int) round($count * 100 / $answeredCount) : 0,
                    ];
                })->values()->all();
            } elseif ($q->type === 'scale') {
                $distribution = [];
                for ($v = 1; $v <= $q->scale_max; $v++) {
                    $distribution[(string) $v] = 0;
                }
                foreach ($scaleRows->get($q->id, collect()) as $row) {
                    $distribution[(string) $row->value_int] = (int) $row->c;
                }
                [$avg, $median] = $this->averageAndMedian($distribution);
                $item['average'] = $avg;
                $item['median'] = $median;
                $item['distribution'] = (object) $distribution; // в JSON — объект {"1": 2, ...}
            } else {
                $item['latest'] = $latestTexts->get($q->id, collect())->pluck('value_text')->values()->all();
            }

            $result['questions'][] = $item;
        }

        return $result;
    }

    /** Среднее и медиана по распределению (значение => количество) */
    public function averageAndMedian(array $distribution): array
    {
        $n = array_sum($distribution);
        if ($n === 0) {
            return [null, null];
        }

        $sum = 0;
        foreach ($distribution as $value => $count) {
            $sum += (int) $value * $count;
        }

        // медиана: элементы с номерами (n+1)/2 — для чётного n среднее двух средних
        $findAt = function (int $position) use ($distribution) {
            $seen = 0;
            foreach ($distribution as $value => $count) {
                $seen += $count;
                if ($seen >= $position) {
                    return (int) $value;
                }
            }

            return null;
        };
        $low = $findAt(intdiv($n + 1, 2));
        $high = $findAt(intdiv($n, 2) + 1);
        $median = ($low + $high) / 2;

        return [round($sum / $n, 2), $median == (int) $median ? (int) $median : $median];
    }
}
