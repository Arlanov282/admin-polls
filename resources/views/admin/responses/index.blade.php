@extends('layouts.admin')
@section('title', 'Ответы')
@section('content')
<div class="d-flex justify-content-between align-items-center">
    <h1 class="h3">Ответы: {{ $poll->title }}</h1>
    <a href="{{ route('admin.polls.export', array_merge(['poll' => $poll->id], $filters)) }}" class="btn btn-success">Экспорт CSV</a>
</div>
<p class="text-muted">Время указано в поясе {{ App\Support\Tz::zone() }}. Всего: {{ $responses->total() }}</p>

@include('admin.responses._filters', ['withSuspicious' => true])

@forelse ($responses as $r)
    @php $byQuestion = $r->answers->groupBy('question_id'); @endphp
    <div class="card mb-3 {{ $r->is_excluded ? 'border-secondary opacity-75' : '' }}">
        <div class="card-header d-flex justify-content-between">
            <div>
                #{{ $r->id }} · {{ App\Support\Tz::show($r->submitted_at, 'd.m.Y H:i:s') }}
                · длительность {{ $r->durationLabel() }}
                @if ($r->is_suspicious)<span class="badge bg-warning text-dark">подозрительное</span>@endif
                @if ($r->is_excluded)<span class="badge bg-secondary">исключено</span>@endif
            </div>
            @can('exclude', $r)
                <form method="POST" action="{{ route('admin.responses.exclude', $r) }}">
                    @csrf <button class="btn btn-sm btn-outline-secondary">{{ $r->is_excluded ? 'Вернуть в статистику' : 'Исключить' }}</button>
                </form>
            @endcan
        </div>
        <div class="card-body">
            <div class="small text-muted mb-2">
                Ссылка: {{ $r->shortLink?->name }} ({{ $r->shortLink?->code }}){{ $r->shortLink?->trashed() ? ' — ссылка удалена' : '' }}
                · IP: {{ $r->ip }} · User-Agent: {{ $r->user_agent }}
            </div>
            <dl class="mb-0">
                @foreach ($questions as $q)
                    @php $a = $byQuestion->get($q->id); @endphp
                    {{-- текст вопроса и вариантов — на момент прохождения (из answers) --}}
                    <dt>{{ $a?->first()->question_text ?? $q->text }}</dt>
                    <dd>{{ $a ? app(App\Services\ResponseExportService::class)->answerText($a) : '— пропущен —' }}</dd>
                @endforeach
            </dl>
        </div>
    </div>
@empty
    <p class="text-muted">Ответов нет</p>
@endforelse
{{ $responses->links() }}
@endsection
