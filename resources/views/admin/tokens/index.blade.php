@extends('layouts.admin')
@section('title', 'API-токены')
@section('content')
<h1 class="h3 mb-3">API-токены</h1>
@if (session('new_token'))
    <div class="alert alert-info">
        Скопируйте токен сейчас — больше он показан не будет:<br>
        <code class="fs-6">{{ session('new_token') }}</code>
    </div>
@endif
<form method="POST" action="{{ route('admin.tokens.store') }}" class="row g-2 mb-4" style="max-width: 600px">
    @csrf
    <div class="col-8">
        <input name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="Название токена">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-4"><button class="btn btn-primary w-100">Создать токен</button></div>
</form>
<table class="table table-bordered bg-white">
    <thead><tr><th>Название</th><th>Создал</th><th>Создан</th><th>Последнее использование</th><th>Статус</th><th></th></tr></thead>
    <tbody>
    @forelse ($tokens as $t)
        <tr>
            <td>{{ $t->name }}</td>
            <td>{{ $t->user->login }}</td>
            <td>{{ App\Support\Tz::show($t->created_at) }}</td>
            <td>{{ App\Support\Tz::show($t->last_used_at) }}</td>
            <td>{{ $t->revoked_at ? 'отозван' : 'активен' }}</td>
            <td>
                @unless ($t->revoked_at)
                    <form method="POST" action="{{ route('admin.tokens.destroy', $t) }}" onsubmit="return confirm('Отозвать токен?')">
                        @csrf @method('DELETE') <button class="btn btn-sm btn-outline-danger">Отозвать</button>
                    </form>
                @endunless
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-muted">Токенов нет</td></tr>
    @endforelse
    </tbody>
</table>
<p class="small text-muted">Пример: <code>curl -H "Authorization: Bearer &lt;токен&gt;" {{ url('/api/polls/1/stats') }}</code></p>
@endsection
