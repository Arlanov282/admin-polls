<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Одно прохождение опроса (таблица responses) */
class PollResponse extends Model
{
    protected $table = 'responses';

    // заполняется только сервером (PollSubmissionService), не из запроса
    protected $fillable = [
        'poll_id', 'short_link_id', 'ip', 'user_agent', 'started_at',
        'submitted_at', 'duration_seconds', 'is_suspicious',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'is_suspicious' => 'boolean',
            'is_excluded' => 'boolean',
            'duration_seconds' => 'integer',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    public function shortLink(): BelongsTo
    {
        return $this->belongsTo(ShortLink::class)->withTrashed();
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class, 'response_id');
    }

    public function durationLabel(): string
    {
        return sprintf('%02d:%02d', intdiv($this->duration_seconds, 60), $this->duration_seconds % 60);
    }
}
