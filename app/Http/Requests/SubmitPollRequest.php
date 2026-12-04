<?php

namespace App\Http\Requests;

use App\Models\Poll;
use App\Models\ShortLink;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Серверная валидация ответов. Правила строятся по вопросам опроса.
 * Опрос берётся из ссылки, которую проверил middleware ResolvePollAccess.
 */
class SubmitPollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function shortLink(): ShortLink
    {
        return $this->attributes->get('shortLink');
    }

    public function poll(): Poll
    {
        return $this->shortLink()->poll;
    }

    public function rules(): array
    {
        $questions = $this->poll()->questions()->with('options')->get();
        $this->attributes->set('questions', $questions);

        $rules = [
            '_form_token' => ['required', 'string', 'size:64'],
            // array:<ids> — ключи только из вопросов этого опроса; чужой/несуществующий вопрос → ошибка
            'answers' => ['nullable', 'array:'.$questions->pluck('id')->implode(',')],
        ];

        foreach ($questions as $q) {
            $key = "answers.{$q->id}";
            $presence = $q->is_required ? 'required' : 'nullable';
            $optionIds = $q->options->pluck('id')->all();

            switch ($q->type) {
                case 'single':
                    $rules[$key] = [$presence, 'integer', Rule::in($optionIds)];
                    break;
                case 'multiple':
                    $rules[$key] = [$presence, 'array', 'min:'.$q->min_choices, 'max:'.$q->max_choices];
                    $rules["$key.*"] = ['integer', 'distinct', Rule::in($optionIds)];
                    break;
                case 'scale':
                    $rules[$key] = [$presence, 'integer', 'between:1,'.$q->scale_max];
                    break;
                case 'text':
                    // TrimStrings уже обрезал пробелы; пустая строка превратилась в null
                    $rules[$key] = [$presence, 'string', 'max:500'];
                    break;
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'answers.*.required' => 'Это обязательный вопрос.',
            'answers.*.in' => 'Выберите вариант из списка.',
            'answers.*.*.in' => 'Выберите вариант из списка.',
            'answers.*.min' => 'Выберите не меньше :min.',
            'answers.*.max' => 'Слишком много выбранных вариантов или символов (максимум :max).',
            'answers.*.between' => 'Значение должно быть от :min до :max.',
            'answers.array' => 'В ответе есть вопрос, которого нет в опросе.',
            '_form_token.*' => 'Форма устарела, откройте опрос заново.',
        ];
    }

    /** Только ответы на вопросы этого опроса */
    public function answers(): array
    {
        return (array) ($this->validated()['answers'] ?? []);
    }
}
