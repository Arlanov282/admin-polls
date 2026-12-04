<?php

namespace App\Http\Requests\Admin;

use App\Models\Poll;
use Illuminate\Validation\Validator;

/**
 * Правила редактирования в зависимости от состояния опроса.
 * Всё проверяется на сервере: подмена полей через DevTools / прямой POST даст ошибку валидации.
 */
class UpdatePollRequest extends StorePollRequest
{
    public function after(): array
    {
        return array_merge(parent::after(), [
            fn (Validator $validator) => $this->validateEditLevel($validator),
        ]);
    }

    private function validateEditLevel(Validator $validator): void
    {
        /** @var Poll $poll */
        $poll = $this->route('poll');
        $level = $poll->editLevel();
        if ($level === Poll::EDIT_FULL) {
            return;
        }

        $existing = $poll->questions()->with('options')->get()->keyBy('id');
        $submitted = collect((array) $this->input('questions', []))->filter(fn ($q) => is_array($q))->values();

        $submittedIds = $submitted->map(fn ($q) => (int) ($q['id'] ?? 0))->all();
        $existingIds = $existing->keys()->all();
        if (collect($submittedIds)->sort()->values()->all() !== collect($existingIds)->sort()->values()->all()) {
            $validator->errors()->add('questions', 'В опубликованном опросе нельзя добавлять и удалять вопросы.');

            return;
        }

        if ($level === Poll::EDIT_TEXTS) {
            if ((int) $this->input('category_id') !== $poll->category_id) {
                $validator->errors()->add('category_id', 'После получения ответов категорию менять нельзя.');
            }
            if ($submittedIds !== $existingIds) { // existing уже отсортированы по position
                $validator->errors()->add('questions', 'После получения ответов нельзя менять порядок вопросов.');
            }
        }

        foreach ($submitted as $i => $q) {
            $question = $existing->get((int) $q['id']);
            $prefix = "questions.$i";

            if (($q['type'] ?? null) !== $question->type) {
                $validator->errors()->add("$prefix.type", 'Тип вопроса менять нельзя.');
            }
            if ((bool) ($q['is_required'] ?? false) !== $question->is_required) {
                $validator->errors()->add("$prefix.is_required", 'Обязательность менять нельзя.');
            }
            foreach (['min_choices', 'max_choices', 'scale_max'] as $param) {
                $sent = isset($q[$param]) && $q[$param] !== '' ? (int) $q[$param] : null;
                if ($sent !== $question->{$param}) {
                    $validator->errors()->add("$prefix.$param", 'Параметры типа менять нельзя.');
                }
            }

            $sentOptionIds = collect($q['options'] ?? [])->map(fn ($o) => (int) ($o['id'] ?? 0))->sort()->values()->all();
            $realOptionIds = $question->options->pluck('id')->sort()->values()->all();
            if ($sentOptionIds !== $realOptionIds) {
                $validator->errors()->add("$prefix.options", 'Нельзя добавлять и удалять варианты ответа.');
            }
        }
    }
}
