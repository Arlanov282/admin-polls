<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Админ-панель') — Admin Polls</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .error-text { color: #dc3545; font-size: .875em; }
        .question-card { border-left: 4px solid #0d6efd; }
    </style>
</head>
<body class="bg-light">
@auth
<nav class="navbar navbar-expand navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="{{ route('admin.polls.index') }}">Admin Polls</a>
        <ul class="navbar-nav me-auto">
            <li class="nav-item"><a class="nav-link" href="{{ route('admin.polls.index') }}">Опросы</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('admin.polls.trashed') }}">Удалённые</a></li>
            @can('viewAny', App\Models\Category::class)
                <li class="nav-item"><a class="nav-link" href="{{ route('admin.categories.index') }}">Категории</a></li>
            @endcan
            <li class="nav-item"><a class="nav-link" href="{{ route('admin.audit.index') }}">Журнал</a></li>
            @can('viewAny', App\Models\ApiToken::class)
                <li class="nav-item"><a class="nav-link" href="{{ route('admin.tokens.index') }}">API-токены</a></li>
            @endcan
        </ul>
        <span class="navbar-text me-3">{{ auth()->user()->name }} ({{ auth()->user()->role === 'admin' ? 'администратор' : 'аналитик' }})</span>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button class="btn btn-outline-light btn-sm">Выйти</button>
        </form>
    </div>
</nav>
@endauth

<main class="container pb-5">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @error('status')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    @yield('content')
</main>
</body>
</html>
