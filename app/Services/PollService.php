<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Question;
use App\Support\Tz;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PollService
{
    public function create(array $data): Poll
    {
        // опрос + вопросы + варианты — одна транзакция: при ошибке ничего не останется
        return DB::transaction(function () use ($data) {
            $poll = new Poll($this->pollAttributes($data));
            $poll->status = Poll::STATUS_DRAFT; // новый опрос — всегда черновик
            $poll->save();

            $this->syncQuestions($poll, $data['questions'], Poll::EDIT_FULL);

            return $poll;
        });
    }

    public function update(Poll $poll, array $data): Poll
    {
        $level = $poll->editLevel();

        return DB::transaction(function () use ($poll, $data, $level) {
            $attributes = $this->pollAttributes($data);
            if ($level === Poll::EDIT_TEXTS) {
                unset($attributes['category_id']); // при наличии ответов категорию менять нельзя
            }
            $poll->fill($attributes)->save();

            $this->syncQuestions($poll, $data['questions'], $level);

            return $poll;
        });
    }

    private function pollAttributes(array $data): array
    {
        return [
            'title' => $data['title'],
            'description' => $data['description'],
            'category_id' => $data['category_id'],
            'starts_at' => Tz::parseLocal($data['starts_at'] ?? null),
            'ends_at' => Tz::parseLocal($data['ends_at'] ?? null),
            'auto_publish' => (bool) ($data['auto_publish'] ?? false),
        ];
    }

    /**
     * Сохраняет вопросы и варианты. Порядок вопросов = порядок в массиве.
     * Для заблокированных уровней (структура/тексты) меняются только тексты (и порядок),
     * всё остальное уже проверено в UpdatePollRequest.
     */
    private function syncQuestions(Poll $poll, array $questions, string $level): void
    {
        $existing = $poll->questions()->with('options')->get()->keyBy('id');
        $keptIds = [];

        foreach (array_values($questions) as $index => $q) {
            $question = isset($q['id']) ? $existing->get((int) $q['id']) : null;

            if ($level !== Poll::EDIT_FULL) {
                // вопрос гарантированно существует (проверено в FormRequest)
                $question->text = $q['text'];
                if ($level === Poll::EDIT_STRUCTURE) {
                    $question->position = $index + 1;
                }
                $question->save();

                foreach ($q['options'] ?? [] as $o) {
                    $option = $question->options->firstWhere('id', (int) $o['id']);
                    $option->text = $o['text'];
                    $option->save();
                }
                continue;
            }

            $attributes = [
                'type' => $q['type'],
                'text' => $q['text'],
                'is_required' => (bool) ($q['is_required'] ?? false),
                'position' => $index + 1,
                'min_choices' => $q['type'] === 'multiple' ? (int) $q['min_choices'] : null,
                'max_choices' => $q['type'] === 'multiple' ? (int) $q['max_choices'] : null,
                'scale_max' => $q['type'] === 'scale' ? (int) $q['scale_max'] : null,
            ];

            if ($question) {
                $question->fill($attributes)->save();
            } else {
                $question = $poll->questions()->create($attributes);
            }
            $keptIds[] = $question->id;

            $this->syncOptions($question, in_array($q['type'], Question::TYPES_WITH_OPTIONS, true) ? ($q['options'] ?? []) : []);
        }

        if ($level === Poll::EDIT_FULL) {
            // удалённые из формы вопросы (их варианты удалятся каскадом)
            $poll->questions()->whereNotIn('id', $keptIds)->get()->each->delete();
        }
    }

    private function syncOptions(Question $question, array $options): void
    {
        $existing = $question->options()->get()->keyBy('id');
        $keptIds = [];

        foreach (array_values($options) as $index => $o) {
            $option = isset($o['id']) ? $existing->get((int) $o['id']) : null;
            $attributes = ['text' => trim($o['text']), 'position' => $index + 1];

            if ($option) {
                $option->fill($attributes)->save();
            } else {
                $option = $question->options()->create($attributes);
            }
            $keptIds[] = $option->id;
        }

        $question->options()->whereNotIn('id', $keptIds)->get()->each->delete();
    }

    /** Возвращает список проблем, мешающих публикации (пустой — можно публиковать) */
    public function publishProblems(Poll $poll): array
    {
        $questions = $poll->questions()->with('options')->get();
        if ($questions->isEmpty()) {
            return ['В опросе нет ни одного вопроса.'];
        }

        $problems = [];
        foreach ($questions as $i => $q) {
            $n = $i + 1;
            $count = $q->options->count();
            if ($q->hasOptions() && ($count < 2 || $count > 6)) {
                $problems[] = "Вопрос {$n}: нужно от 2 до 6 вариантов.";
            }
            if ($q->type === 'multiple' && ! (1 <= $q->min_choices && $q->min_choices <= $q->max_choices && $q->max_choices <= $count)) {
                $problems[] = "Вопрос {$n}: неверные min/max.";
            }
            if ($q->type === 'scale' && ! in_array($q->scale_max, [5, 10], true)) {
                $problems[] = "Вопрос {$n}: N должно быть 5 или 10.";
            }
        }

        return $problems;
    }

    /** Переходы: черновик → опубликован → закрыт; закрыт → опубликован (если период не истёк) */
    public function changeStatus(Poll $poll, string $target): void
    {
        $from = $poll->status;
        $allowed = match ($from) {
            Poll::STATUS_DRAFT => [Poll::STATUS_PUBLISHED],
            Poll::STATUS_PUBLISHED => [Poll::STATUS_CLOSED],
            Poll::STATUS_CLOSED => [Poll::STATUS_PUBLISHED],
            default => [],
        };

        if (! in_array($target, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Такой переход статуса запрещён.']);
        }

        if ($target === Poll::STATUS_PUBLISHED) {
            if ($from === Poll::STATUS_CLOSED && $poll->ends_at && $poll->ends_at->lte(now())) {
                throw ValidationException::withMessages(['status' => 'Дата окончания уже прошла — опрос нельзя опубликовать снова.']);
            }
            $problems = $this->publishProblems($poll);
            if ($problems) {
                throw ValidationException::withMessages(['status' => $problems]);
            }
        }

        $poll->status = $target;
        $poll->save();
    }
}
