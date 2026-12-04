<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    public const TYPES = [
        'single' => 'Один вариант',
        'multiple' => 'Несколько вариантов',
        'scale' => 'Шкала',
        'text' => 'Свободный ответ',
    ];

    public const TYPES_WITH_OPTIONS = ['single', 'multiple'];

    protected $fillable = ['type', 'text', 'is_required', 'position', 'min_choices', 'max_choices', 'scale_max'];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'position' => 'integer',
            'min_choices' => 'integer',
            'max_choices' => 'integer',
            'scale_max' => 'integer',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position');
    }

    public function hasOptions(): bool
    {
        return in_array($this->type, self::TYPES_WITH_OPTIONS, true);
    }
}
