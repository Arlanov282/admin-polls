<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Poll extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Черновик',
        self::STATUS_PUBLISHED => 'Опубликован',
        self::STATUS_CLOSED => 'Закрыт',
    ];

    // уровни редактирования (п. 3, таблица правил)
    public const EDIT_FULL = 'full';         // черновик
    public const EDIT_STRUCTURE = 'structure'; // опубликован/закрыт, ответов нет
    public const EDIT_TEXTS = 'texts';       // есть хотя бы один ответ

    // status НЕ в fillable — защита от mass assignment, меняется только через PollService
    protected $fillable = ['category_id', 'title', 'description', 'starts_at', 'ends_at', 'auto_publish'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'auto_publish' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }

    public function shortLinks(): HasMany
    {
        return $this->hasMany(ShortLink::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(PollResponse::class);
    }

    public function editLevel(): string
    {
        if ($this->status === self::STATUS_DRAFT) {
            return self::EDIT_FULL;
        }

        return $this->responses()->exists() ? self::EDIT_TEXTS : self::EDIT_STRUCTURE;
    }

    public function isRunningAt(CarbonInterface $now): bool
    {
        if ($this->status !== self::STATUS_PUBLISHED) {
            return false;
        }
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->ends_at && $now->gte($this->ends_at)) {
            return false;
        }

        return true;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
