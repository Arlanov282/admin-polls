@extends('public.layout')
@section('title', $poll->title)
@section('content')
<div class="card card-body mb-3">
    <div class="text-muted small">{{ $poll->category->title }}</div>
    <h1 class="h3">{{ $poll->title }}</h1>
    <p class="mb-0">{{ $poll->description }}</p>
</div>

@if ($errors->any())
    <div class="alert alert-danger">Проверьте ответы — есть ошибки.</div>
@endif

<form method="POST" action="{{ url('/'.$link->code) }}" id="poll-form">
    @csrf
    <input type="hidden" name="_form_token" value="{{ $token }}">

    @foreach ($questions as $i => $q)
        @php $name = "answers[{$q->id}]"; $key = "answers.{$q->id}"; $old = old($key); @endphp
        <div class="card card-body mb-3 question" data-type="{{ $q->type }}" data-required="{{ $q->is_required ? 1 : 0 }}" data-min="{{ $q->min_choices }}">
            <label class="fw-bold mb-2">{{ $i + 1 }}. {{ $q->text }} @if ($q->is_required)<span class="text-danger">*</span>@endif</label>

            @if ($q->type === 'single')
                @foreach ($q->options as $o)
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="{{ $name }}" value="{{ $o->id }}" id="o{{ $o->id }}" @checked((string) $old === (string) $o->id)>
                        <label class="form-check-label" for="o{{ $o->id }}">{{ $o->text }}</label>
                    </div>
                @endforeach
            @elseif ($q->type === 'multiple')
                <div class="small text-muted mb-1">Выберите от {{ $q->min_choices }} до {{ $q->max_choices }}</div>
                @foreach ($q->options as $o)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="{{ $name }}[]" value="{{ $o->id }}" id="o{{ $o->id }}" @checked(in_array((string) $o->id, array_map('strval', (array) $old), true))>
                        <label class="form-check-label" for="o{{ $o->id }}">{{ $o->text }}</label>
                    </div>
                @endforeach
            @elseif ($q->type === 'scale')
                <div class="btn-group flex-wrap" role="group">
                    @for ($v = 1; $v <= $q->scale_max; $v++)
                        <input type="radio" class="btn-check" name="{{ $name }}" value="{{ $v }}" id="q{{ $q->id }}v{{ $v }}" @checked((string) $old === (string) $v)>
                        <label class="btn btn-outline-primary" for="q{{ $q->id }}v{{ $v }}">{{ $v }}</label>
                    @endfor
                </div>
            @else
                <textarea name="{{ $name }}" class="form-control" maxlength="500" rows="3">{{ $old }}</textarea>
            @endif

            @foreach ($errors->get($key.'*') ?: $errors->get($key) as $messages)
                @foreach ((array) $messages as $message)
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @endforeach
            @endforeach
        </div>
    @endforeach
    @error('answers')<div class="alert alert-danger">{{ $message }}</div>@enderror
    @error('_form_token')<div class="alert alert-danger">{{ $message }}</div>@enderror

    <button class="btn btn-primary btn-lg" id="submit-btn">Завершить опрос</button>
</form>

<script>
// кнопка недоступна, пока не отвечены обязательные вопросы (сервер всё равно проверяет сам)
(function () {
    const form = document.getElementById('poll-form');
    const btn = document.getElementById('submit-btn');
    function answered(q) {
        const type = q.dataset.type;
        if (type === 'text') return q.querySelector('textarea').value.trim() !== '';
        const checked = q.querySelectorAll('input:checked').length;
        if (type === 'multiple') return checked >= Number(q.dataset.min || 1);
        return checked === 1;
    }
    function update() {
        btn.disabled = [...form.querySelectorAll('.question[data-required="1"]')].some(q => !answered(q));
    }
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('submit', () => { setTimeout(() => btn.disabled = true, 0); }); // от двойного клика
    update();
})();
</script>
@endsection
