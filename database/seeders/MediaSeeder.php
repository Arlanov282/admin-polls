<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Poll;
use App\Services\ShortLinkGenerator;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Данные из папки media: категории и опросы с вопросами */
class MediaSeeder extends Seeder
{
    public function run(ShortLinkGenerator $links): void
    {
        $categories = json_decode(file_get_contents(base_path('media/categories.json')), true, flags: JSON_THROW_ON_ERROR);
        $polls = json_decode(file_get_contents(base_path('media/polls.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($categories, $polls, $links) {
            $byTitle = [];
            foreach ($categories as $c) {
                $byTitle[$c['title']] = Category::create(['title' => $c['title']]);
            }

            foreach ($polls as $p) {
                $poll = new Poll([
                    'category_id' => $byTitle[$p['category']]->id,
                    'title' => $p['title'],
                    'description' => $p['description'],
                    'starts_at' => $p['starts_at'] ? Carbon::parse($p['starts_at'])->utc() : null,
                    'ends_at' => $p['ends_at'] ? Carbon::parse($p['ends_at'])->utc() : null,
                ]);
                $poll->status = $p['status'];
                $poll->save();

                foreach ($p['questions'] as $i => $q) {
                    $question = $poll->questions()->create([
                        'type' => $q['type'],
                        'text' => $q['text'],
                        'is_required' => $q['required'] ?? true,
                        'position' => $i + 1,
                        'min_choices' => $q['type'] === 'multiple' ? ($q['min_choices'] ?? 1) : null,
                        'max_choices' => $q['type'] === 'multiple' ? ($q['max_choices'] ?? count($q['options'])) : null,
                        'scale_max' => $q['type'] === 'scale' ? ($q['scale_max'] ?? 5) : null,
                    ]);
                    foreach ($q['options'] ?? [] as $j => $text) {
                        $question->options()->create(['text' => $text, 'position' => $j + 1]);
                    }
                }

                // демонстрационная ссылка для каждого не-черновика
                if ($poll->status !== Poll::STATUS_DRAFT) {
                    $links->create($poll, ['name' => 'Основная ссылка']);
                }
            }
        });
    }
}
