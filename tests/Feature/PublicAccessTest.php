<?php

namespace Tests\Feature;

use App\Models\Poll;
use App\Services\PollSubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesPolls;
use Tests\TestCase;

/** Каждая строка таблицы п. 5 и порядок проверок */
class PublicAccessTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    public function test_unknown_code_and_draft_poll_return_404(): void
    {
        $this->get('/abcdefabcdef')->assertNotFound();

        $link = $this->makeLink($this->makePoll(Poll::STATUS_DRAFT));
        $this->get('/'.$link->code)->assertNotFound();
    }

    public function test_deleted_link_or_deleted_poll_return_410(): void
    {
        $link = $this->makeLink($this->makePoll());
        $link->delete();
        $this->get('/'.$link->code)->assertStatus(410)->assertSee('Опрос больше не доступен');

        $poll = $this->makePoll();
        $link2 = $this->makeLink($poll);
        $poll->delete();
        $this->get('/'.$link2->code)->assertStatus(410);
    }

    public function test_inactive_or_expired_link_returns_403(): void
    {
        $link = $this->makeLink($this->makePoll());
        $link->is_active = false;
        $link->save();
        $this->get('/'.$link->code)->assertForbidden()->assertSee('Ссылка недействительна');

        $expired = $this->makeLink($this->makePoll());
        $expired->expires_at = now()->subMinute();
        $expired->save();
        $this->get('/'.$expired->code)->assertForbidden()->assertSee('Ссылка недействительна');
    }

    public function test_closed_or_out_of_period_poll_returns_403_with_start_date(): void
    {
        $closed = $this->makeLink($this->makePoll(Poll::STATUS_CLOSED));
        $this->get('/'.$closed->code)->assertForbidden()->assertSee('Опрос не проводится');

        // 2030-01-01 00:00 UTC = 06:00 в Asia/Bishkek
        $future = $this->makeLink($this->makePoll(Poll::STATUS_PUBLISHED, ['starts_at' => '2030-01-01 00:00:00']));
        $this->get('/'.$future->code)->assertForbidden()->assertSee('Опрос не проводится')->assertSee('01.01.2030 06:00');

        $ended = $this->makeLink($this->makePoll(Poll::STATUS_PUBLISHED, ['ends_at' => now()->subHour()]));
        $this->get('/'.$ended->code)->assertForbidden();
    }

    public function test_exhausted_limit_returns_403(): void
    {
        $link = $this->makeLink($this->makePoll(), ['max_uses' => 1]);
        $link->completions_count = 1;
        $link->save();

        $this->get('/'.$link->code)->assertForbidden()->assertSee('Лимит прохождений исчерпан');
    }

    public function test_already_completed_browser_sees_message_with_200(): void
    {
        $link = $this->makeLink($this->makePoll());

        $this->withCookie(PollSubmissionService::doneCookie($link), '1')
            ->get('/'.$link->code)->assertOk()->assertSee('Вы уже прошли этот опрос');
    }

    public function test_all_checks_passed_shows_form(): void
    {
        $poll = $this->makePoll();
        $link = $this->makeLink($poll);

        $this->get('/'.$link->code)->assertOk()
            ->assertSee($poll->title)->assertSee('Завершить опрос')->assertSee('*');
        $this->assertSame(1, $link->fresh()->visits_count);
    }

    public function test_checks_are_applied_in_table_order(): void
    {
        // удалённая + неактивная ссылка закрытого опроса → 410 (строка 2 раньше строк 3–4)
        $link = $this->makeLink($this->makePoll(Poll::STATUS_CLOSED));
        $link->is_active = false;
        $link->save();
        $link->delete();
        $this->get('/'.$link->code)->assertStatus(410);

        // неактивная ссылка закрытого опроса → «Ссылка недействительна» (строка 3 раньше 4)
        $link2 = $this->makeLink($this->makePoll(Poll::STATUS_CLOSED));
        $link2->is_active = false;
        $link2->save();
        $this->get('/'.$link2->code)->assertForbidden()->assertSee('Ссылка недействительна');

        // закрытый опрос + исчерпанный лимит → «Опрос не проводится» (строка 4 раньше 5)
        $link3 = $this->makeLink($this->makePoll(Poll::STATUS_CLOSED), ['max_uses' => 1]);
        $link3->completions_count = 1;
        $link3->save();
        $this->get('/'.$link3->code)->assertForbidden()->assertSee('Опрос не проводится');

        // лимит исчерпан + уже проходил → 403 лимит (строка 5 раньше 6)
        $link4 = $this->makeLink($this->makePoll(), ['max_uses' => 1]);
        $link4->completions_count = 1;
        $link4->save();
        $this->withCookie(PollSubmissionService::doneCookie($link4), '1')
            ->get('/'.$link4->code)->assertForbidden();
    }

    public function test_repeated_visit_within_30_minutes_is_not_counted(): void
    {
        $link = $this->makeLink($this->makePoll());

        $first = $this->get('/'.$link->code);
        $cookie = PollSubmissionService::seenCookie($link);
        $this->assertNotNull($first->getCookie($cookie, false));

        $this->withCookie($cookie, '1')->get('/'.$link->code)->assertOk();
        $this->assertSame(1, $link->fresh()->visits_count);
    }
}
