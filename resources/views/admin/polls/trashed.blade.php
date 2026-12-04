@extends('layouts.admin')
@section('title', 'Удалённые опросы')
@section('content')
<h1 class="h3 mb-3">Удалённые опросы</h1>
<p class="text-muted">Восстановление невозможно; ответы и статистика доступны только для просмотра.</p>
<table class="table table-bordered bg-white">
    <thead><tr><th>Заголовок</th><th>Категория</th><th>Ответов</th><th>Удалён</th><th></th></tr></thead>
    <tbody>
    @forelse ($polls as $poll)
        <tr>
            <td>{{ $poll->title }}</td>
            <td>{{ $poll->category->title }}</td>
            <td>{{ $poll->responses_count }}</td>
            <td>{{ App\Support\Tz::show($poll->deleted_at) }}</td>
            <td>
                <a href="{{ route('admin.polls.responses', $poll) }}" class="btn btn-sm btn-outline-secondary">Ответы</a>
                <a href="{{ route('admin.polls.stats', $poll) }}" class="btn btn-sm btn-outline-secondary">Статистика</a>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-muted">Удалённых опросов нет</td></tr>
    @endforelse
    </tbody>
</table>
{{ $polls->links() }}
@endsection
