<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesPolls;
use Tests\TestCase;

/** Вариант 7, функция G */
class AutoScheduleTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    public function test_expired_published_poll_is_closed_and_logged_as_system(): void
    {
        $expired = $this->makePoll(Poll::STATUS_PUBLISHED, ['ends_at' => now()->subMinute()]);
        $running = $this->makePoll(Poll::STATUS_PUBLISHED, ['ends_at' => now()->addDay()]);

        $this->artisan('polls:schedule')->assertSuccessful();

        $this->assertSame(Poll::STATUS_CLOSED, $expired->fresh()->status);
        $this->assertSame(Poll::STATUS_PUBLISHED, $running->fresh()->status);

        $log = AuditLog::where('entity_type', 'Poll')->where('entity_id', $expired->id)->firstOrFail();
        $this->assertSame('system', User::find($log->user_id)->login);
        $this->assertSame(['status' => 'closed'], $log->new_values);
    }

    public function test_draft_with_auto_publish_is_published_when_start_time_comes(): void
    {
        $ready = $this->makePoll(Poll::STATUS_DRAFT, ['auto_publish' => true, 'starts_at' => now()->subMinute()]);
        $notYet = $this->makePoll(Poll::STATUS_DRAFT, ['auto_publish' => true, 'starts_at' => now()->addHour()]);
        $manual = $this->makePoll(Poll::STATUS_DRAFT, ['auto_publish' => false, 'starts_at' => now()->subMinute()]);

        $this->artisan('polls:schedule')->assertSuccessful();

        $this->assertSame(Poll::STATUS_PUBLISHED, $ready->fresh()->status);
        $this->assertSame(Poll::STATUS_DRAFT, $notYet->fresh()->status);
        $this->assertSame(Poll::STATUS_DRAFT, $manual->fresh()->status);
    }

    public function test_system_user_cannot_log_in(): void
    {
        User::factory()->create(['login' => 'system', 'password' => 'secret', 'role' => User::ROLE_SYSTEM]);

        $this->post('/admin/login', ['login' => 'system', 'password' => 'secret'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }
}
