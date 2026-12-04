<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\FormToken;
use App\Models\PollResponse;
use App\Models\ShortLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PollSubmissionService
{
    public const RESULT_OK = 'ok';
    public const RESULT_LIMIT = 'limit';
    public const RESULT_DUPLICATE = 'duplicate';

    public const SEEN_MINUTES = 30;

    public static function doneCookie(ShortLink $link): string
    {
        return 'poll_done_'.$link->id;
    }

    public static function seenCookie(ShortLink $link): string
    {
        return 'poll_seen_'.$link->id;
    }

    /** cookie шифруется Laravel (EncryptCookies), подделать значение без APP_KEY нельзя */
    public function alreadyCompleted(Request $request, ShortLink $link): bool
    {
        return $request->cookie(self::doneCookie($link)) === '1';
    }

    /** Переход учитывается, если этот браузер не открывал форму последние 30 минут */
    public function registerVisit(Request $request, ShortLink $link): bool
    {
        if ($request->cookie(self::seenCookie($link)) === '1') {
            return false;
        }
        // через query builder — без событий модели, чтобы не писать в журнал
        ShortLink::whereKey($link->id)->increment('visits_count');

        return true;
    }

    /** Токен формы: фиксирует момент выдачи формы сервером. При ошибке валидации переиспользуется. */
    public function issueToken(ShortLink $link, ?string $oldToken): FormToken
    {
        if ($oldToken) {
            $existing = FormToken::where('token', $oldToken)
                ->where('short_link_id', $link->id)
                ->whereNull('used_at')
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return FormToken::create([
            'short_link_id' => $link->id,
            'token' => bin2hex(random_bytes(32)),
            'issued_at' => now(),
        ]);
    }

    /**
     * Сохранение прохождения. Всё в одной транзакции:
     * строка ссылки блокируется (SELECT ... FOR UPDATE), поэтому две одновременные
     * отправки при лимите 1 выполнятся по очереди и вторая увидит исчерпанный лимит.
     */
    public function submit(ShortLink $link, array $answers, string $token, Request $request): string
    {
        return DB::transaction(function () use ($link, $answers, $token, $request) {
            $locked = ShortLink::whereKey($link->id)->lockForUpdate()->firstOrFail();
            if ($locked->isLimitReached()) {
                return self::RESULT_LIMIT;
            }

            $formToken = FormToken::where('token', $token)
                ->where('short_link_id', $link->id)
                ->lockForUpdate()
                ->first();
            if (! $formToken || $formToken->used_at !== null) {
                return self::RESULT_DUPLICATE; // повторная отправка той же формы
            }
            $formToken->used_at = now();
            $formToken->save();

            $questions = $link->poll->questions()->with('options')->get();

            $now = now();
            $duration = (int) max(0, $now->getTimestamp() - $formToken->issued_at->getTimestamp());
            $threshold = config('polls.seconds_per_question') * $questions->count();

            $response = PollResponse::create([
                'poll_id' => $link->poll_id,
                'short_link_id' => $link->id,
                'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 512),
                'started_at' => $formToken->issued_at,
                'submitted_at' => $now,
                'duration_seconds' => $duration,
                'is_suspicious' => $duration < $threshold,
            ]);

            Answer::insert($this->buildAnswerRows($response->id, $questions, $answers));

            ShortLink::whereKey($link->id)->increment('completions_count');

            return self::RESULT_OK;
        });
    }

    /** Строки таблицы answers; тексты вопроса и варианта копируются «на момент прохождения» */
    public function buildAnswerRows(int $responseId, $questions, array $answers): array
    {
        $rows = [];
        foreach ($questions as $q) {
            $value = $answers[$q->id] ?? null;
            if ($value === null || $value === '' || $value === []) {
                continue; // необязательный вопрос пропущен
            }

            $base = [
                'response_id' => $responseId,
                'question_id' => $q->id,
                'question_text' => $q->text,
                'option_id' => null,
                'option_text' => null,
                'value_int' => null,
                'value_text' => null,
            ];

            switch ($q->type) {
                case 'single':
                case 'multiple':
                    foreach ((array) $value as $optionId) {
                        $option = $q->options->firstWhere('id', (int) $optionId);
                        $rows[] = ['option_id' => $option->id, 'option_text' => $option->text] + $base;
                    }
                    break;
                case 'scale':
                    $rows[] = ['value_int' => (int) $value] + $base;
                    break;
                case 'text':
                    $rows[] = ['value_text' => trim((string) $value)] + $base;
                    break;
            }
        }

        return $rows;
    }
}
