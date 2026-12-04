@extends('layouts.admin')
@section('title', 'Журнал действий')
@section('content')
<h1 class="h3 mb-3">Журнал действий</h1>
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="user" class="form-select">
            <option value="">Все пользователи</option>
            @foreach ($users as $u)<option value="{{ $u->id }}" @selected(($filters['user'] ?? '') == $u->id)>{{ $u->login }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select name="entity" class="form-select">
            <option value="">Все сущности</option>
            @foreach ($entities as $e)<option value="{{ $e }}" @selected(($filters['entity'] ?? '') === $e)>{{ $e }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control"></div>
    <div class="col-md-2"><input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control"></div>
    <div class="col-md-2"><button class="btn btn-secondary w-100">Применить</button></div>
</form>
<table class="table table-sm table-bordered bg-white small">
    <thead><tr><th>Дата</th><th>Пользователь</th><th>IP</th><th>Действие</th><th>Сущность</th><th>Было</th><th>Стало</th></tr></thead>
    <tbody>
    @forelse ($logs as $log)
        <tr>
            <td class="text-nowrap">{{ App\Support\Tz::show($log->created_at, 'd.m.Y H:i:s') }}</td>
            <td>{{ $log->user?->login ?? 'system' }}</td>
            <td>{{ $log->ip }}</td>
            <td>{{ $log->action }}</td>
            <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
            <td><code>{{ $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE) : '' }}</code></td>
            <td><code>{{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '' }}</code></td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-muted">Записей нет</td></tr>
    @endforelse
    </tbody>
</table>
{{ $logs->links() }}
@endsection
