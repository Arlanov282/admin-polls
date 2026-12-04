<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Concerns\CreatesPolls;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('login:admin|127.0.0.1');
        User::factory()->create(['login' => 'admin', 'password' => 'toor']);
    }

    public function test_guest_is_redirected_to_login_form(): void
    {
        $this->get('/admin/polls')->assertRedirect('/admin/login');
        $this->get('/admin/categories')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Вход в админ-панель');
    }

    public function test_admin_can_login_and_password_is_hashed(): void
    {
        $this->assertNotSame('toor', User::where('login', 'admin')->value('password'));

        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])->assertRedirect('/admin/polls');
        $this->assertAuthenticated();
    }

    public function test_login_is_blocked_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['login' => 'admin', 'password' => 'wrong'])->assertSessionHasErrors('login');
        }

        // даже правильный пароль не пускает, пока действует блокировка
        $response = $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor']);
        $response->assertSessionHasErrors('login');
        $this->assertStringContainsString('Повторите через', session('errors')->first('login'));
        $this->assertGuest();
    }

    public function test_successful_login_resets_attempt_counter(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->post('/admin/login', ['login' => 'admin', 'password' => 'wrong']);
        }
        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor']);
        $this->assertAuthenticated();
        $this->assertSame(0, RateLimiter::attempts('login:admin|127.0.0.1'));
    }

    public function test_logout_works_only_by_post(): void
    {
        $user = User::where('login', 'admin')->first();

        $this->actingAs($user)->get('/admin/logout')->assertStatus(405);
        $this->actingAs($user)->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }
}
