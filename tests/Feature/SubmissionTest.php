<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\FormToken;
use App\Models\PollResponse;
use App\Services\PollSubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesPolls;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    public function test_valid_submission_is_saved_and_thanks_shown(): void
    {
        $poll = $this->makePoll();
        $link = $this->makeLink($poll);

        $this->submitPoll($link, $this->validAnswers($poll))->assertRedirect('/'.$link->code);
        $this->get('/'.$link->code)->assertOk()->assertSee('Спасибо за прохождение опроса');

        $response = PollResponse::firstOrFail();
        $this->assertSame($link->id, $response->short_link_id);
        $this->assertSame(5, Answer::where('response_id', $response->id)->count()); // multiple → 2 строки
        $this->assertSame(1, $link->fresh()->completions_count);
    }

    public function test_option_from_another_question_is_validation_error(): void
    {
        $poll = $this->makePoll();
        $link = $this->makeLink($poll);
        $q = $poll->questions()->with('options')->get();
        $answers = $this->validAnswers($poll);
        $answers[$q[0]->id] = $q[1]->options[0]->id; // вариант из чужого вопроса

        $this->submitPoll($link, $answers)->assertSessionHasErrors("answers.{$q[0]->id}");
        $this->assertSame(0, PollResponse::count());

        // несуществующий вопрос в запросе — тоже ошибка валидации, а не 500
        $answers = $this->validAnswers($poll) + [999999 => 'x'];
        $this->submitPoll($link, $answers)->assertSessionHasErrors('answers');
        $this->assertSame(0, PollResponse::count());
    }

    public function test_type_rules_are_checked_on_server(): void
    {
        $poll = $this->makePoll();
        $link = $this->makeLink($poll);
        $q = $poll->questions()->with('options')->get();
        $answers = $this->validAnswers($poll);
        $answers[$q[1]->id] = [$q[1]->options[0]->id, $q[1]->options[1]->id, $q[1]->options[2]->id]; // больше max=2
        $answers[$q[2]->id] = 6;               // вне шкалы 1..5
        $answers[$q[3]->id] = str_repeat('я', 501); // длиннее 500

        $this->submitPoll($link, $answers)->assertSessionHasErrors([
            "answers.{$q[1]->id}", "answers.{$q[2]->id}", "answers.{$q[3]->id}",
        ]);
        $this->assertSame(0, PollResponse::count());
    }

    public function test_limit_is_never_exceeded(): void
    {
        $poll = $this->makePoll();
        $link = $this->makeLink($poll, ['max_uses' => 1]);

        // два браузера открыли форму до того, как кто-то отправил
        $this->get('/'.$link->code)->assertOk();
        $this->get('/'.$link->code)->assertOk();
        [$t1, $t2] = FormToken::where('short_link_id', $link->id)->orderBy('id')->pluck('token')->all();

        $this->post('/'.$link->code, ['_form_token' => $t1, 'answers' => $this->validAnswers($poll)]);
        $this->post('/'.$link->code, ['_form_token' => $t2, 'answers' => $this->validAnswers($poll)]);

        $this->assertSame(1, PollResponse::count());
        $this->assertSame(1, $link->fresh()->completions_count);
    }

    public function test_same_browser_cannot_complete_twice(): void
    {
        $poll = $this->makePoll();
        $link = $this->makeLink($poll);

        $first = $this->submitPoll($link, $this->validAnswers($poll));
        $cookie = $first->getCookie(PollSubmissionService::doneCookie($link), false);
        $this->assertNotNull($cookie);
         $this->flushSession(); // экран «Спасибо» показывается один раз, дальше — новое открытие страницы
        // браузер с этой cookie
          $this->withCookie(PollSubmissionService::doneCookie($link), '1')
            ->get('/'.$link->code)->assertOk()->assertSee('Вы уже прошли этот опрос');
        $this->withCookie(PollSubmissionService::doneCookie($link), '1')
            ->post('/'.$link->code, ['_form_token' => str_repeat('a', 64), 'answers' => $this->validAnswers($poll)]);

        $this->assertSame(1, PollResponse::count());
    }

    public function test_resubmitting_same_form_token_does_not_create_second_record(): void
    {
        $poll = $this->makePoll();
        $link = $this->makeLink($poll);

        $this->get('/'.$link->code);
        $token = FormToken::where('short_link_id', $link->id)->value('token');
        $payload = ['_form_token' => $token, 'answers' => $this->validAnswers($poll)];

        $this->post('/'.$link->code, $payload); // двойной клик
        $this->post('/'.$link->code, $payload);

        $this->assertSame(1, PollResponse::count());
    }

    public function test_changing_option_text_keeps_original_text_in_saved_answers(): void
    {
        $poll = $this->makePoll();
        $link = $this->makeLink($poll);
        $this->submitPoll($link, $this->validAnswers($poll));

        $option = $poll->questions()->first()->options()->first();
        $option->text = 'Новый текст';
        $option->save();

        $answer = Answer::where('option_id', $option->id)->firstOrFail();
        $this->assertSame('A', $answer->option_text);

        $this->actingAs($this->admin())
            ->get("/admin/polls/{$poll->id}/responses")->assertSee('A')
            ->assertDontSee('Новый текст');
        $this->get("/admin/polls/{$poll->id}/stats")->assertSee('Новый текст'); // статистика — актуальный текст
    }

    public function test_too_fast_submission_is_marked_suspicious(): void
    {
        $poll = $this->makePoll(); // 4 вопроса × 2 с = 8 с
        $link = $this->makeLink($poll);
        $this->submitPoll($link, $this->validAnswers($poll));
        $this->assertTrue(PollResponse::first()->is_suspicious);

        $link2 = $this->makeLink($poll);
        $this->get('/'.$link2->code);
        $token = FormToken::where('short_link_id', $link2->id)->first();
        $token->issued_at = now()->subMinute(); // форма выдана минуту назад
        $token->save();
        $this->post('/'.$link2->code, ['_form_token' => $token->token, 'answers' => $this->validAnswers($poll)]);

        $this->assertFalse(PollResponse::where('short_link_id', $link2->id)->first()->is_suspicious);
    }

    public function test_more_than_10_submissions_per_minute_get_429(): void
    {
        $link = $this->makeLink($this->makePoll());
        for ($i = 0; $i < 10; $i++) {
            $this->post('/'.$link->code, []);
        }
        $this->post('/'.$link->code, [])->assertStatus(429);
    }
}
