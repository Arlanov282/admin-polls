<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'entity_type', 'entity_id', 'old_values', 'new_values', 'ip'];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // журнал нельзя изменить или удалить средствами приложения
        static::updating(fn () => throw new LogicException('Записи журнала нельзя изменять.'));
        static::deleting(fn () => throw new LogicException('Записи журнала нельзя удалять.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
