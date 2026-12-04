<?php

namespace App\Services;

use App\Models\Poll;
use Illuminate\Support\Facades\DB;

class PollCopyService
{
    public function copy(Poll $source): Poll
    {
        return DB::transaction(function () use ($source) {
            $copy = new Poll([
                'category_id' => $source->category_id,
                'title' => $this->copyTitle($source->title),
                'description' => $source->description,
                'starts_at' => $source->starts_at,
                'ends_at' => $source->ends_at,
            ]);
            $copy->status = Poll::STATUS_DRAFT;
            $copy->save();

            // копируем вопросы и варианты; ссылки и ответы — нет
            foreach ($source->questions()->with('options')->get() as $q) {
                $newQ = $copy->questions()->create($q->only([
                    'type', 'text', 'is_required', 'position', 'min_choices', 'max_choices', 'scale_max',
                ]));
                foreach ($q->options as $o) {
                    $newQ->options()->create($o->only(['text', 'position']));
                }
            }

            return $copy;
        });
    }

    /** «Название (копия)», затем «(копия 2)», «(копия 3)»… */
    public function copyTitle(string $title): string
    {
        $base = mb_substr($title, 0, 230);
        $candidate = "{$base} (копия)";
        $n = 2;
        while (Poll::withTrashed()->where('title', $candidate)->exists()) {
            $candidate = "{$base} (копия {$n})";
            $n++;
        }

        return $candidate;
    }
}
