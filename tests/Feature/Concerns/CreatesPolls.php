<?php

namespace Tests\Feature\Concerns;

use App\Models\Category;
use App\Models\FormToken;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\ShortLinkGenerator;

trait CreatesPolls
{
    protected function admin(): User
    {
        return User::factory()->create(['login' => 'admin_'.uniqid()]);
    }

    protected function analyst(): User
    {
        return User::factory()->analyst()->create(['login' => 'analyst_'.uniqid()]);
    }

    /** Опрос: single (3 варианта), multiple (3 варианта, 1..2), scale 1..5, text (необязательный) */
    protected function makePoll(string $status = Poll::STATUS_PUBLISHED, array $attrs = []): Poll
    {
        $category = Category::firstOrCreate(['title_key' => 'тест'], ['title' => 'Тест']);
        $poll = new Poll(array_merge([
            'category_id' => $category->id,
            'title' => 'Опрос '.uniqid(),
            'description' => 'Описание',
        ], $attrs));
        $poll->status = $status;
        $poll->save();

        $single = $poll->questions()->create(['type' => 'single', 'text' => 'Один вариант?', 'is_required' => true, 'position' => 1]);
        foreach (['A', 'B', 'C'] as $i => $t) {
            $single->options()->create(['text' => $t, 'position' => $i + 1]);
        }
        $multiple = $poll->questions()->create(['type' => 'multiple', 'text' => 'Несколько?', 'is_required' => true, 'position' => 2, 'min_choices' => 1, 'max_choices' => 2]);
        foreach (['X', 'Y', 'Z'] as $i => $t) {
            $multiple->options()->create(['text' => $t, 'position' => $i + 1]);
        }
        $poll->questions()->create(['type' => 'scale', 'text' => 'Оценка?', 'is_required' => true, 'position' => 3, 'scale_max' => 5]);
        $poll->questions()->create(['type' => 'text', 'text' => 'Комментарий?', 'is_required' => false, 'position' => 4]);

        return $poll->fresh();
    }

    protected function makeLink(Poll $poll, array $data = []): ShortLink
    {
        return app(ShortLinkGenerator::class)->create($poll, array_merge(['name' => 'Тестовая'], $data));
    }

    /** Корректные ответы на опрос из makePoll() */
    protected function validAnswers(Poll $poll): array
    {
        $q = $poll->questions()->with('options')->get()->values();

        return [
            $q[0]->id => $q[0]->options[0]->id,
            $q[1]->id => [$q[1]->options[0]->id, $q[1]->options[1]->id],
            $q[2]->id => 4,
            $q[3]->id => 'Хорошо',
        ];
    }

    /** Открыть форму (получить токен) и отправить ответы */
    protected function submitPoll(ShortLink $link, array $answers, array $cookies = [])
    {
        $this->withCookies($cookies)->get('/'.$link->code)->assertOk();
        $token = FormToken::where('short_link_id', $link->id)->latest('id')->value('token');

        return $this->withCookies($cookies)->post('/'.$link->code, ['_form_token' => $token, 'answers' => $answers]);
    }

    /** Данные формы создания опроса */
    protected function pollPayload(array $override = []): array
    {
        $category = Category::firstOrCreate(['title_key' => 'тест'], ['title' => 'Тест']);

        return array_merge([
            'title' => 'Новый опрос',
            'description' => 'Описание опроса',
            'category_id' => $category->id,
            'questions' => [
                ['type' => 'single', 'text' => 'Первый вопрос', 'is_required' => '1', 'options' => [['text' => 'Да'], ['text' => 'Нет']]],
                ['type' => 'scale', 'text' => 'Второй вопрос', 'is_required' => '1', 'scale_max' => 10],
            ],
        ], $override);
    }
}
