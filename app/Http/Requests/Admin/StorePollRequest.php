<?php

namespace App\Http\Requests\Admin;

use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // переиндексируем вопросы/варианты 0..n, чтобы ключи ошибок совпадали с порядком в форме
        $questions = array_values((array) $this->input('questions', []));
        foreach ($questions as $i => $q) {
            if (is_array($q) && isset($q['options']) && is_array($q['options'])) {
                $questions[$i]['options'] = array_values($q['options']);
            }
        }
        $this->merge(['questions' => $questions]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', Rule::when($this->filled('starts_at'), 'after:starts_at')],
            'auto_publish' => ['nullable', 'boolean'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*' => ['array'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.type' => ['required', Rule::in(array_keys(Question::TYPES))],
            'questions.*.text' => ['required', 'string', 'min:3', 'max:255'],
            'questions.*.is_required' => ['nullable', 'boolean'],
            'questions.*.min_choices' => ['nullable', 'integer'],
            'questions.*.max_choices' => ['nullable', 'integer'],
            'questions.*.scale_max' => ['nullable', 'integer'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*' => ['array'],
            'questions.*.options.*.id' => ['nullable', 'integer'],
            'questions.*.options.*.text' => ['required', 'string', 'max:128'],
        ];
    }

    /** Правила, зависящие от типа вопроса, — с ошибкой у конкретного поля */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach ((array) $this->input('questions', []) as $i => $q) {
                    if (! is_array($q)) {
                        continue;
                    }
                    $this->validateQuestionType($validator, $i, $q);
                }
            },
        ];
    }

    private function validateQuestionType(Validator $validator, int $i, array $q): void
    {
        $type = $q['type'] ?? null;
        $options = is_array($q['options'] ?? null) ? $q['options'] : [];
        $count = count($options);
        $prefix = "questions.$i";

        if (in_array($type, Question::TYPES_WITH_OPTIONS, true)) {
            if ($count < 2 || $count > 6) {
                $validator->errors()->add("$prefix.options", 'Нужно от 2 до 6 вариантов ответа.');
            }
            // уникальность вариантов в пределах вопроса без учёта регистра
            $seen = [];
            foreach ($options as $j => $o) {
                $key = mb_strtolower(trim((string) ($o['text'] ?? '')));
                if ($key === '') {
                    continue;
                }
                if (isset($seen[$key])) {
                    $validator->errors()->add("$prefix.options.$j.text", 'Такой вариант уже есть в этом вопросе.');
                }
                $seen[$key] = true;
            }
        } elseif ($count > 0) {
            $validator->errors()->add("$prefix.options", 'Для этого типа варианты ответа не задаются.');
        }

        if ($type === 'multiple') {
            $min = filter_var($q['min_choices'] ?? null, FILTER_VALIDATE_INT);
            $max = filter_var($q['max_choices'] ?? null, FILTER_VALIDATE_INT);
            if ($min === false || $min < 1) {
                $validator->errors()->add("$prefix.min_choices", 'min должно быть целым числом не меньше 1.');
            }
            if ($max === false || ($min !== false && $max < $min) || $max > $count) {
                $validator->errors()->add("$prefix.max_choices", 'Должно выполняться: min ≤ max ≤ количество вариантов.');
            }
        }

        if ($type === 'scale' && ! in_array((int) ($q['scale_max'] ?? 0), [5, 10], true)) {
            $validator->errors()->add("$prefix.scale_max", 'N должно быть 5 или 10.');
        }
    }

    public function attributes(): array
    {
        return [
            'title' => 'заголовок',
            'description' => 'описание',
            'category_id' => 'категория',
            'starts_at' => 'начало',
            'ends_at' => 'окончание',
            'questions' => 'вопросы',
            'questions.*.type' => 'тип',
            'questions.*.text' => 'вопрос',
            'questions.*.options.*.text' => 'вариант ответа',
        ];
    }

    public function messages(): array
    {
        return [
            'questions.required' => 'Добавьте хотя бы один вопрос.',
            'ends_at.after' => 'Окончание должно быть строго позже начала.',
        ];
    }
}
