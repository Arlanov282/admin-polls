@extends('layouts.admin')
@section('title', 'Опросы')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3">Опросы</h1>
    @can('create', App\Models\Poll::class)
        <a href="{{ route('admin.polls.create') }}" class="btn btn-primary">Создать опрос</a>
    @endcan
</div>

{{-- фильтры в GET-параметрах: ссылку можно скопировать --}}
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3"><input name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Поиск по заголовку"></div>
    <div class="col-md-2">
        <select name="category" class="form-select">
            <option value="">Все категории</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(($filters['category'] ?? '') == $c->id)>{{ $c->title }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">Все статусы</option>
            @foreach (App\Models\Poll::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="sort" class="form-select">
            <option value="created_at" @selected(($filters['sort'] ?? '') === 'created_at')>По дате создания</option>
            <option value="responses_count" @selected(($filters['sort'] ?? '') === 'responses_count')>По числу ответов</option>
        </select>
    </div>
    <div class="col-md-1">
        <select name="dir" class="form-select">
            <option value="desc" @selected(($filters['dir'] ?? 'desc') === 'desc')>↓</option>
            <option value="asc" @selected(($filters['dir'] ?? '') === 'asc')>↑</option>
        </select>
    </div>
    <div class="col-md-2"><button class="btn btn-secondary w-100">Применить</button></div>
</form>

<table class="table table-bordered bg-white align-middle">
    <thead><tr><th>Заголовок</th><th>Категория</th><th>Статус</th><th>Ответов</th><th>Создан</th><th style="width: 330px"></th></tr></thead>
    <tbody>
    @forelse ($polls as $poll)
        <tr>
            <td>{{ $poll->title }}</td>
            <td>{{ $poll->category->title }}</td>
            <td>{{ $poll->statusLabel() }}@if ($poll->auto_publish && $poll->status === 'draft')<br><small class="text-muted">автопубликация {{ App\Support\Tz::show($poll->starts_at) }}</small>@endif</td>
            <td>{{ $poll->responses_count }}</td>
            <td>{{ App\Support\Tz::show($poll->created_at) }}</td>
            <td>
                <div class="d-flex flex-wrap gap-1">
                    @can('update', $poll)
                        <a href="{{ route('admin.polls.edit', $poll) }}" class="btn btn-sm btn-outline-primary">Изменить</a>
                        <a href="{{ route('admin.polls.links.index', $poll) }}" class="btn btn-sm btn-outline-secondary">Ссылки</a>
                    @endcan
                    <a href="{{ route('admin.polls.responses', $poll) }}" class="btn btn-sm btn-outline-secondary">Ответы</a>
                    <a href="{{ route('admin.polls.stats', $poll) }}" class="btn btn-sm btn-outline-secondary">Статистика</a>
                    @can('changeStatus', $poll)
                        @php $next = ['draft' => 'published', 'published' => 'closed', 'closed' => 'published'][$poll->status]; @endphp
                        <form method="POST" action="{{ route('admin.polls.status', $poll) }}">
                            @csrf
                            <input type="hidden" name="status" value="{{ $next }}">
                            <button class="btn btn-sm btn-outline-success">{{ $next === 'closed' ? 'Закрыть' : 'Опубликовать' }}</button>
                        </form>
                    @endcan
                    @can('copy', $poll)
                        <form method="POST" action="{{ route('admin.polls.copy', $poll) }}">
                            @csrf <button class="btn btn-sm btn-outline-secondary">Копировать</button>
                        </form>
                    @endcan
                    @can('delete', $poll)
                        <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}" onsubmit="return confirm('Удалить опрос?')">
                            @csrf @method('DELETE') <button class="btn btn-sm btn-outline-danger">Удалить</button>
                        </form>
                    @endcan
                </div>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-muted">Опросов не найдено</td></tr>
    @endforelse
    </tbody>
</table>
{{ $polls->links() }}
@endsection
