<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Централизованный журнал: подключается к моделям в AppServiceProvider.
 * Пишется только то, что сделано авторизованным пользователем в админ-панели.
 */
class AuditObserver
{
    /** пользователь, от имени которого пишется журнал вне HTTP (консоль, планировщик) */
    private static ?User $actor = null;

    /** Выполнить действия от имени пользователя (например, system) — они попадут в журнал */
    public static function actingAs(User $user, callable $callback): mixed
    {
        $previous = self::$actor;
        self::$actor = $user;
        try {
            return $callback();
        } finally {
            self::$actor = $previous;
        }
    }

    private const IGNORED = ['created_at', 'updated_at', 'password', 'remember_token', 'token_hash', 'title_key'];

    public function created(Model $model): void
    {
        $this->write('created', $model, null, $this->clean($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $changes = $this->clean($model->getChanges());
        if (! $changes) {
            return;
        }
        $old = [];
        foreach (array_keys($changes) as $key) {
            $old[$key] = $model->getOriginal($key);
        }
        // soft delete приходит как updated(deleted_at) + deleted — второе событие и так запишется
        if (array_keys($changes) === ['deleted_at']) {
            return;
        }
        $this->write('updated', $model, $old, $changes);
    }

    public function deleted(Model $model): void
    {
        $this->write('deleted', $model, null, null);
    }

    private function clean(array $values): array
    {
        return array_diff_key($values, array_flip(self::IGNORED));
    }

    private function write(string $action, Model $model, ?array $old, ?array $new): void
    {
        if (self::$actor) {
            $userId = self::$actor->id;
            $ip = null;
        } elseif (Auth::check() && request()->is('admin', 'admin/*')) {
            $userId = Auth::id();
            $ip = request()->ip();
        } else {
            return;
        }

        AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => class_basename($model),
            'entity_id' => $model->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'ip' => $ip,
        ]);
    }
}
