<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\User;
use App\Observers\AuditObserver;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Вариант 7, функция G. Запускается ежеминутно планировщиком:
 * — закрывает опубликованные опросы, у которых наступила дата окончания;
 * — публикует черновики с отметкой «опубликовать автоматически», когда наступило время начала.
 * Изменения пишутся в журнал от имени пользователя «system».
 */
class PollScheduleService
{
    public function __construct(private PollService $polls) {}

    /** @return array{closed: int, published: int} */
    public function run(?CarbonInterface $now = null): array
    {
        $now ??= now();

        return AuditObserver::actingAs($this->systemUser(), function () use ($now) {
            $closed = 0;
            $toClose = Poll::where('status', Poll::STATUS_PUBLISHED)
                ->whereNotNull('ends_at')->where('ends_at', '<=', $now)
                ->get();
            foreach ($toClose as $poll) {
                $poll->status = Poll::STATUS_CLOSED;
                $poll->save();
                $closed++;
            }

            $published = 0;
            $toPublish = Poll::where('status', Poll::STATUS_DRAFT)
                ->where('auto_publish', true)
                ->whereNotNull('starts_at')->where('starts_at', '<=', $now)
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now))
                ->get();
            foreach ($toPublish as $poll) {
                // черновик с ошибками в вопросах не публикуем — те же правила, что и при ручной публикации
                if ($this->polls->publishProblems($poll)) {
                    continue;
                }
                $poll->status = Poll::STATUS_PUBLISHED;
                $poll->auto_publish = false;
                $poll->save();
                $published++;
            }

            return ['closed' => $closed, 'published' => $published];
        });
    }

    private function systemUser(): User
    {
        return User::firstOrCreate(
            ['login' => 'system'],
            ['name' => 'system', 'password' => Str::random(40), 'role' => User::ROLE_SYSTEM],
        );
    }
}
