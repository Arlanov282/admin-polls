<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    public function showLogin(): View
    {
        return view('admin.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        // счётчик для пары «логин + IP»
        $key = 'login:'.Str::lower($request->input('login')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withInput($request->only('login'))
                ->with('lockout_seconds', $seconds)
                ->withErrors(['login' => "Слишком много попыток входа. Повторите через {$seconds} сек."]);
        }

        $credentials = $request->only('login', 'password') + ['role' => ['admin', 'analyst']]; // system войти не может

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Неверный логин или пароль.']);
        }

        RateLimiter::clear($key);          // успешный вход сбрасывает счётчик
        $request->session()->regenerate(); // новый идентификатор сессии (защита от фиксации сессии)

        return redirect()->intended(route('admin.polls.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
