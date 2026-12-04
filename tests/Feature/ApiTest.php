<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesPolls;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    private function token(bool $revoked = false): string
    {
        $plain = bin2hex(random_bytes(16));
        $token = new ApiToken(['name' => 'test']);
        $token->user_id = $this->admin()->id;
        $token->token_hash = ApiToken::hash($plain);
        $token->revoked_at = $revoked ? now() : null;
        $token->save();

        return $plain;
    }

    public function test_401_without_token_or_with_revoked_token(): void
    {
        $poll = $this->makePoll();

        $this->getJson("/api/polls/{$poll->id}/stats")->assertUnauthorized();
        $this->withToken('wrong')->getJson("/api/polls/{$poll->id}/stats")->assertUnauthorized();
        $this->withToken($this->token(revoked: true))->getJson("/api/polls/{$poll->id}/stats")->assertUnauthorized();
    }

    public function test_json_structure_matches_specification(): void
    {
        $poll = $this->makePoll();
        $this->submitPoll($this->makeLink($poll), $this->validAnswers($poll));

        $this->withToken($this->token())->getJson("/api/polls/{$poll->id}/stats")
            ->assertOk()
            ->assertJsonStructure([
                'poll' => ['id', 'title', 'status', 'responses_count'],
                'questions' => [
                    0 => ['id', 'type', 'text', 'answered', 'options' => [['id', 'text', 'count', 'percent']]],
                    2 => ['id', 'type', 'text', 'answered', 'average', 'median', 'distribution'],
                ],
            ])
            ->assertJsonPath('poll.id', $poll->id)
            ->assertJsonPath('poll.status', 'published')
            ->assertJsonPath('poll.responses_count', 1)
            ->assertJsonPath('questions.0.type', 'single')
            ->assertJsonPath('questions.0.answered', 1)
            ->assertJsonPath('questions.0.options.0.count', 1)
            ->assertJsonPath('questions.0.options.0.percent', 100)
            ->assertJsonPath('questions.2.type', 'scale')
            ->assertJsonPath('questions.2.median', 4)
            ->assertJsonPath('questions.2.distribution.4', 1)
            ->assertJsonPath('questions.2.distribution.1', 0);
    }

    public function test_404_for_missing_or_deleted_poll(): void
    {
        $token = $this->token();
        $this->withToken($token)->getJson('/api/polls/999999/stats')->assertNotFound();

        $poll = $this->makePoll();
        $poll->delete();
        $this->withToken($token)->getJson("/api/polls/{$poll->id}/stats")->assertNotFound();
    }

    public function test_rate_limit_60_per_minute_per_token(): void
    {
        $poll = $this->makePoll();
        $token = $this->token();
        for ($i = 0; $i < 60; $i++) {
            $this->withToken($token)->getJson("/api/polls/{$poll->id}/stats")->assertOk();
        }
        $this->withToken($token)->getJson("/api/polls/{$poll->id}/stats")->assertStatus(429);
    }
}
