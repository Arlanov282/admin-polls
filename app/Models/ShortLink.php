<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShortLink extends Model
{
    use SoftDeletes;

    // code, is_active и счётчики не заполняются из запроса
    protected $fillable = ['name', 'max_uses', 'expires_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'max_uses' => 'integer',
            'visits_count' => 'integer',
            'completions_count' => 'integer',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    public function url(): string
    {
        return url('/'.$this->code);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lte(now());
    }

    public function isLimitReached(): bool
    {
        return $this->max_uses !== null && $this->completions_count >= $this->max_uses;
    }

    public function statusLabel(): string
    {
        return match (true) {
            ! $this->is_active => 'неактивна',
            $this->isExpired() => 'истёк срок',
            $this->isLimitReached() => 'лимит исчерпан',
            default => 'активна',
        };
    }

    public function remaining(): ?int
    {
        return $this->max_uses === null ? null : max(0, $this->max_uses - $this->completions_count);
    }

    /** Конверсия «—» при 0 переходов, иначе с одним знаком после запятой */
    public function conversion(): string
    {
        if ($this->visits_count === 0) {
            return '—';
        }

        return number_format($this->completions_count / $this->visits_count * 100, 1, ',', '').' %';
    }
}
