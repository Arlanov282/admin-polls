<?php

namespace App\Http\Requests\Admin;

use App\Support\Tz;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => [
                'bail', 'nullable', 'date', // bail: не запускать проверку «в будущем» для некорректной даты
                function (string $attribute, mixed $value, Closure $fail) {
                    // дата вводится в поясе варианта
                    if (Tz::parseLocal($value)?->lte(now())) {
                        $fail('Срок действия должен быть в будущем.');
                    }
                },
            ],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'название', 'max_uses' => 'лимит прохождений', 'expires_at' => 'срок действия'];
    }
}
