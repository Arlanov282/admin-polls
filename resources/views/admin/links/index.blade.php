@extends('layouts.admin')
@section('title', 'Короткие ссылки')
@section('content')
<h1 class="h3">Короткие ссылки</h1>
<p class="text-muted">Опрос: {{ $poll->title }} ({{ $poll->statusLabel() }})</p>

<form method="POST" action="{{ route('admin.polls.links.store', $poll) }}" class="card card-body mb-4">
    @csrf
    <div class="row g-2">
        <div class="col-md-4">
            <label class="form-label">Название</label>
            <input name="name" value="{{ old('name') }}" maxlength="64" class="form-control @error('name') is-invalid @enderror" placeholder="Рассылка в Telegram">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <label class="form-label">Лимит прохождений</label>
            <input type="number" min="1" name="max_uses" value="{{ old('max_uses') }}" class="form-control @error('max_uses') is-invalid @enderror">
            @error('max_uses')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <label class="form-label">Срок действия ({{ App\Support\Tz::zone() }})</label>
            <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}" class="form-control @error('expires_at') is-invalid @enderror">
            @error('expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Создать</button></div>
    </div>
</form>

<table class="table table-bordered bg-white align-middle">
    <thead><tr><th>URL</th><th>Название</th><th>Переходов</th><th>Прохождений</th><th>Конверсия</th><th>Остаток лимита</th><th>Срок</th><th>Статус</th><th></th></tr></thead>
    <tbody>
    @forelse ($links as $link)
        <tr>
            <td><code>{{ $link->url() }}</code></td>
            <td>{{ $link->name }}</td>
            <td>{{ $link->visits_count }}</td>
            <td>{{ $link->completions_count }}</td>
            <td>{{ $link->conversion() }}</td>
            <td>{{ $link->remaining() ?? '∞' }}</td>
            <td>{{ App\Support\Tz::show($link->expires_at) }}</td>
            <td>{{ $link->statusLabel() }}</td>
            <td class="text-nowrap">
                <form method="POST" action="{{ route('admin.links.toggle', $link) }}" class="d-inline">
                    @csrf <button class="btn btn-sm btn-outline-secondary">{{ $link->is_active ? 'Деактивировать' : 'Активировать' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.links.destroy', $link) }}" class="d-inline" onsubmit="return confirm('Удалить ссылку без возможности восстановления?')">
                    @csrf @method('DELETE') <button class="btn btn-sm btn-outline-danger">Удалить</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="9" class="text-muted">Ссылок пока нет</td></tr>
    @endforelse
    </tbody>
</table>
<a href="{{ route('admin.polls.index') }}">← К опросам</a>
@endsection
