@extends('layouts.admin')
@section('title', 'Статистика')
@section('content')
<h1 class="h3">Статистика: {{ $poll->title }}</h1>
<p>Всего прохождений (без исключённых): <b>{{ $stats['poll']['responses_count'] }}</b></p>

@include('admin.responses._filters', ['withSuspicious' => false])

@foreach ($stats['questions'] as $i => $q)
    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h6">{{ $i + 1 }}. {{ $q['text'] }}
                <span class="text-muted">({{ App\Models\Question::TYPES[$q['type']] }}) — ответили {{ $q['answered'] }}</span>
            </h2>
            @if (! ($requiredMap[$q['id']] ?? true))
                <div class="small text-muted mb-2">Пропусков: {{ $stats['poll']['responses_count'] - $q['answered'] }}</div>
            @endif

            @if (in_array($q['type'], ['single', 'multiple']))
                <ul class="mb-0">
                    @foreach ($q['options'] as $o)
                        <li>{{ $o['text'] }} – {{ App\Support\Plural::answers($o['count']) }} ({{ $o['percent'] }} %)</li>
                    @endforeach
                </ul>
                @if ($q['type'] === 'multiple')
                    <div class="small text-muted mt-1">Процент считается от ответивших на вопрос, сумма может превышать 100 %.</div>
                @endif
            @elseif ($q['type'] === 'scale')
                <p class="mb-1">Среднее: <b>{{ $q['average'] !== null ? number_format($q['average'], 2, ',', '') : '—' }}</b>,
                    медиана: <b>{{ $q['median'] ?? '—' }}</b></p>
                <ul class="mb-0">
                    @foreach ($q['distribution'] as $value => $count)
                        <li>{{ $value }} – {{ App\Support\Plural::answers($count) }}</li>
                    @endforeach
                </ul>
            @else
                <p class="mb-1">{{ App\Support\Plural::answers($q['answered']) }}. Последние:</p>
                <ul class="mb-0">
                    @forelse ($q['latest'] as $text)
                        <li>{{ $text }}</li>
                    @empty
                        <li class="text-muted">нет ответов</li>
                    @endforelse
                </ul>
            @endif
        </div>
    </div>
@endforeach
@endsection
