<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // права проверяет middleware can: (Policy) ещё до валидации
    }

    public function rules(): array
    {
        $current = $this->route('category');

        return [
            'title' => [
                'required', 'string', 'min:3', 'max:255',
                // «Спорт» и « спорт » — дубликаты: сравниваем нормализованный ключ
                function (string $attribute, mixed $value, Closure $fail) use ($current) {
                    $exists = Category::where('title_key', Category::makeKey($value))
                        ->when($current, fn ($q) => $q->whereKeyNot($current->id))
                        ->exists();
                    if ($exists) {
                        $fail('Категория с таким заголовком уже существует.');
                    }
                },
            ],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'заголовок'];
    }
}
