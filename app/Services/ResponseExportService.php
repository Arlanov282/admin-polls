<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\PollResponse;
use App\Support\Tz;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Потоковый CSV: память не растёт с числом прохождений (порции по 500 через chunkById) */
class ResponseExportService
{
    public function stream(Poll $poll, ResponseFilter $filter): StreamedResponse
    {
        $questions = $poll->questions()->get();

        return response()->streamDownload(function () use ($poll, $filter, $questions) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM, чтобы Excel понял UTF-8

            $header = ['ID', 'Дата и время ('.Tz::zone().')', 'Ссылка', 'Код', 'IP', 'User-Agent', 'Длительность', 'Подозрительное', 'Исключено'];
            foreach ($questions as $q) {
                $header[] = $q->text;
            }
            fputcsv($out, $header, ';');

            $query = $filter->apply(PollResponse::query()->where('poll_id', $poll->id))
                ->with(['answers', 'shortLink']);

            $query->chunkById(500, function ($chunk) use ($out, $questions) {
                foreach ($chunk as $response) {
                    $byQuestion = $response->answers->groupBy('question_id');
                    $row = [
                        $response->id,
                        Tz::show($response->submitted_at, 'd.m.Y H:i:s'),
                        $response->shortLink?->name.($response->shortLink?->trashed() ? ' (удалена)' : ''),
                        $response->shortLink?->code,
                        $response->ip,
                        $response->user_agent,
                        $response->durationLabel(),
                        $response->is_suspicious ? 'да' : 'нет',
                        $response->is_excluded ? 'да' : 'нет',
                    ];
                    foreach ($questions as $q) {
                        $row[] = $this->answerText($byQuestion->get($q->id));
                    }
                    fputcsv($out, $row, ';');
                }
                flush();
            });

            fclose($out);
        }, 'poll-'.$poll->id.'-responses.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Текст ответа на момент прохождения; несколько вариантов через « | » */
    public function answerText($answers): string
    {
        if (! $answers || $answers->isEmpty()) {
            return '';
        }
        $first = $answers->first();
        if ($first->option_id !== null) {
            return $answers->pluck('option_text')->implode(' | ');
        }

        return (string) ($first->value_int ?? $first->value_text);
    }
}
