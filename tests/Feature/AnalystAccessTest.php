<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Category;
use App\Models\Poll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesPolls;
use Tests\TestCase;

class AnalystAccessTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    public function test_analyst_gets_403_on_every_mutating_route(): void
    {
        $poll = $this->makePoll();
        $link = $this->makeLink($poll);
        $category = Category::first();
        $token = new ApiToken(['name' => 't']);
        $token->user_id = $this->admin()->id;
        $token->token_hash = ApiToken::hash('x');
        $token->save();

        $this->actingAs($this->analyst());

        $routes = [
            ['post', '/admin/categories'],
            ['put', "/admin/categories/{$category->id}"],
            ['delete', "/admin/categories/{$category->id}"],
            ['post', '/admin/polls'],
            ['put', "/admin/polls/{$poll->id}"],
            ['delete', "/admin/polls/{$poll->id}"],
            ['post', "/admin/polls/{$poll->id}/copy"],
            ['post', "/admin/polls/{$poll->id}/status"],
            ['post', "/admin/polls/{$poll->id}/links"],
            ['post', "/admin/links/{$link->id}/toggle"],
            ['delete', "/admin/links/{$link->id}"],
            ['post', '/admin/tokens'],
            ['delete', "/admin/tokens/{$token->id}"],
        ];

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url, ['title' => 'Взлом'])->assertForbidden();
        }

        // ничего не изменилось
        $this->assertSame(1, Poll::count());
        $this->assertNull($poll->fresh()->deleted_at);
        $this->assertTrue($link->fresh()->is_active);
    }

    public function test_analyst_can_view_polls_responses_stats_and_audit(): void
    {
        $poll = $this->makePoll();
        $this->actingAs($this->analyst());

        $this->get('/admin/polls')->assertOk()->assertSee($poll->title)->assertDontSee('Создать опрос');
        $this->get("/admin/polls/{$poll->id}/responses")->assertOk();
        $this->get("/admin/polls/{$poll->id}/stats")->assertOk();
        $this->get("/admin/polls/{$poll->id}/responses/export")->assertOk();
        $this->get('/admin/audit')->assertOk();
    }
}
