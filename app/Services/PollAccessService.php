<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use App\Support\Tz;
use Carbon\CarbonInterface;

class PollAccessService
{
    /**
     * Проверки строго в порядке таблицы п. 5.
     * Возвращает ссылку (с загруженным опросом) или AccessDenied.
     * Строка «уже прошёл» проверяется в контроллере, т. к. зависит от cookie.
     */
    public function check(string $code, ?CarbonInterface $now = null): ShortLink|AccessDenied
    {
        $now ??= now();

        $link = ShortLink::withTrashed()->where('code', $code)->first();
        $poll = $link ? Poll::withTrashed()->with('category')->find($link->poll_id) : null;

        // 1. кода нет или опрос — черновик
        if (! $link || ! $poll || $poll->status === Poll::STATUS_DRAFT) {
            return new AccessDenied(404, 'Страница не найдена');
        }

        // 2. ссылка или опрос удалены
        if ($link->trashed() || $poll->trashed()) {
            return new AccessDenied(410, 'Опрос больше не доступен');
        }

        // 3. ссылка выключена или истекла
        if (! $link->is_active || ($link->expires_at && $link->expires_at->lte($now))) {
            return new AccessDenied(403, 'Ссылка недействительна');
        }

        // 4. опрос закрыт или вне периода проведения
        if (! $poll->isRunningAt($now)) {
            $details = null;
            if ($poll->status === Poll::STATUS_PUBLISHED && $poll->starts_at && $now->lt($poll->starts_at)) {
                $details = 'Опрос начнётся '.Tz::show($poll->starts_at);
            }

            return new AccessDenied(403, 'Опрос не проводится', $details);
        }

        // 5. лимит прохождений
        if ($link->isLimitReached()) {
            return new AccessDenied(403, 'Лимит прохождений исчерпан');
        }

        $link->setRelation('poll', $poll);

        return $link;
    }
}
