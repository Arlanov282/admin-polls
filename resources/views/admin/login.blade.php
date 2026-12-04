@extends('layouts.admin')
@section('title', 'Вход')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-4">
        <div class="card mt-5">
            <div class="card-body">
                <h1 class="h4 mb-3">Вход в админ-панель</h1>
                <form method="POST" action="{{ route('admin.login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Логин</label>
                        <input name="login" value="{{ old('login') }}" class="form-control @error('login') is-invalid @enderror" required autofocus>
                        @error('login')<div class="invalid-feedback" id="login-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Пароль</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary w-100" id="login-btn">Войти</button>
                </form>
            </div>
        </div>
    </div>
</div>
@if (session('lockout_seconds'))
<script>
    // обратный отсчёт до разблокировки
    (function () {
        let left = {{ (int) session('lockout_seconds') }};
        const el = document.getElementById('login-error');
        const btn = document.getElementById('login-btn');
        btn.disabled = true;
        const timer = setInterval(function () {
            left--;
            if (left <= 0) { clearInterval(timer); btn.disabled = false; el.textContent = 'Можно повторить попытку.'; return; }
            el.textContent = 'Слишком много попыток входа. Повторите через ' + left + ' сек.';
        }, 1000);
    })();
</script>
@endif
@endsection
