@extends('layouts.admin')
@section('title', $poll->exists ? 'Редактирование опроса' : 'Новый опрос')
@section('content')
@php
    $levelText = [
        'full' => null,
        'structure' => 'Опрос опубликован или закрыт: можно менять тексты, категорию, период и порядок вопросов. Добавлять/удалять вопросы и варианты, менять тип и параметры нельзя.',
        'texts' => 'У опроса уже есть ответы: можно менять только заголовок, описание, период и тексты вопросов и вариантов.',
    ][$level];
@endphp

<h1 class="h3 mb-3">{{ $poll->exists ? 'Редактирование: '.$poll->title : 'Новый опрос' }}</h1>
@if ($poll->exists)<p>Статус: <b>{{ $poll->statusLabel() }}</b></p>@endif
@if ($levelText)<div class="alert alert-warning">{{ $levelText }}</div>@endif
@if ($errors->any())<div class="alert alert-danger">Проверьте форму: есть ошибки.</div>@endif

<form method="POST" action="{{ $poll->exists ? route('admin.polls.update', $poll) : route('admin.polls.store') }}" id="poll-form">
    @csrf
    @if ($poll->exists) @method('PUT') @endif

    <div class="card card-body mb-3">
        <div class="mb-3">
            <label class="form-label">Заголовок</label>
            <input name="title" value="{{ old('title', $poll->title) }}" class="form-control @error('title') is-invalid @enderror">
            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">Описание</label>
            <textarea name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $poll->description) }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label">Категория</label>
                <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" @if ($level === 'texts') disabled @endif>
                    <option value="">—</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $poll->category_id) == $c->id)>{{ $c->title }}</option>
                    @endforeach
                </select>
                @if ($level === 'texts')<input type="hidden" name="category_id" value="{{ $poll->category_id }}">@endif
                @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Начало ({{ App\Support\Tz::zone() }})</label>
                <input type="datetime-local" name="starts_at" value="{{ $startsAt }}" class="form-control @error('starts_at') is-invalid @enderror">
                @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Окончание ({{ App\Support\Tz::zone() }})</label>
                <input type="datetime-local" name="ends_at" value="{{ $endsAt }}" class="form-control @error('ends_at') is-invalid @enderror">
                @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    @if ($level === 'full')
        <div class="card card-body mb-3">
            <input type="hidden" name="auto_publish" value="0">
            <div class="form-check">
                <input type="checkbox" name="auto_publish" value="1" id="auto_publish" class="form-check-input" @checked(old('auto_publish', $poll->auto_publish))>
                <label for="auto_publish" class="form-check-label">Опубликовать автоматически, когда наступит дата начала</label>
            </div>
            @error('auto_publish')<div class="error-text">{{ $message }}</div>@enderror
        </div>
    @endif

    <h2 class="h5">Вопросы</h2>
    @error('questions')<div class="alert alert-danger">{{ $message }}</div>@enderror
    <div id="questions"></div>
    @if ($level === 'full')
        <button type="button" class="btn btn-outline-primary mb-3" id="add-question">+ Добавить вопрос</button>
    @endif

    <div>
        <button class="btn btn-primary">Сохранить</button>
        <a href="{{ route('admin.polls.index') }}" class="btn btn-link">К списку</a>
    </div>
</form>

<script>
(function () {
      // данные из PHP: директива json экранирует их для безопасной вставки в JS
    const level = @json($level);
    const types = @json(App\Models\Question::TYPES);
    let questions = @json(array_values($formQuestions ?? []));
    const errors = @json($errors->getMessages());

    const container = document.getElementById('questions');
    const full = level === 'full';
    const canReorder = level !== 'texts';

    function el(tag, attrs, children) {
        const node = document.createElement(tag);
        Object.entries(attrs || {}).forEach(([k, v]) => {
            if (k === 'text') node.textContent = v;      // только textContent — без XSS
            else if (k === 'value') node.value = v ?? '';
            else if (k === 'checked') node.checked = !!v;
            else if (k === 'disabled') node.disabled = !!v;
            else node.setAttribute(k, v);
        });
        (children || []).forEach(c => node.appendChild(c));
        return node;
    }

    function errorFor(key) {
        return errors[key] ? el('div', { class: 'error-text', text: errors[key].join(' ') }) : null;
    }

    function field(labelText, input, key) {
        const wrap = el('div', { class: 'mb-2' }, [el('label', { class: 'form-label small', text: labelText }), input]);
        const err = errorFor(key);
        if (err) { input.classList.add('is-invalid'); wrap.appendChild(err); }
        return wrap;
    }

    function hidden(name, value) {
        return el('input', { type: 'hidden', name: name, value: value ?? '' });
    }

    // собираем текущие значения из DOM перед перерисовкой
    function collect() {
        questions = [...container.querySelectorAll('.question-card')].map(card => {
            const get = s => card.querySelector(s);
            return {
                id: get('[data-f=id]').value || null,
                type: get('[data-f=type]').value,
                text: get('[data-f=text]').value,
                is_required: (r => r.type === 'checkbox' ? r.checked : r.value === '1')(get('[data-f=is_required]')),
                min_choices: get('[data-f=min_choices]')?.value ?? null,
                max_choices: get('[data-f=max_choices]')?.value ?? null,
                scale_max: get('[data-f=scale_max]')?.value ?? null,
                options: [...card.querySelectorAll('.option-row')].map(r => ({
                    id: r.querySelector('[data-f=oid]').value || null,
                    text: r.querySelector('[data-f=otext]').value,
                })),
            };
        });
    }

    function render() {
        container.innerHTML = '';
        questions.forEach((q, i) => container.appendChild(renderQuestion(q, i)));
    }

    function renderQuestion(q, i) {
        const p = `questions[${i}]`, k = `questions.${i}`;
        const card = el('div', { class: 'card card-body mb-3 question-card' });

        const head = el('div', { class: 'd-flex justify-content-between mb-2' }, [el('b', { text: 'Вопрос ' + (i + 1) })]);
        const tools = el('div', { class: 'btn-group btn-group-sm' });
        if (canReorder) {
            tools.appendChild(btn('↑', () => move(i, -1)));
            tools.appendChild(btn('↓', () => move(i, 1)));
        }
        if (full) tools.appendChild(btn('Удалить', () => { collect(); questions.splice(i, 1); render(); }, 'btn-outline-danger'));
        head.appendChild(tools);
        card.appendChild(head);

        card.appendChild(hidden(`${p}[id]`, q.id)).setAttribute('data-f', 'id');

        // тип
        let typeInput;
        if (full) {
            typeInput = el('select', { name: `${p}[type]`, class: 'form-select', 'data-f': 'type' });
            Object.entries(types).forEach(([v, l]) => typeInput.appendChild(el('option', { value: v, text: l })));
            typeInput.value = q.type || 'single';
            typeInput.addEventListener('change', () => { collect(); render(); });
            card.appendChild(field('Тип', typeInput, `${k}.type`));
        } else {
            card.appendChild(hidden(`${p}[type]`, q.type)).setAttribute('data-f', 'type');
            card.appendChild(el('div', { class: 'small text-muted mb-2', text: 'Тип: ' + types[q.type] }));
            const e = errorFor(`${k}.type`); if (e) card.appendChild(e);
        }

        card.appendChild(field('Текст вопроса', el('input', { name: `${p}[text]`, class: 'form-control', value: q.text, 'data-f': 'text' }), `${k}.text`));

        // обязательность
        const req = q.is_required === undefined || q.is_required === null ? true : (q.is_required === true || q.is_required === '1' || q.is_required === 1);
        if (full) {
            card.appendChild(hidden(`${p}[is_required]`, '0'));
            const cb = el('input', { type: 'checkbox', name: `${p}[is_required]`, value: '1', class: 'form-check-input', checked: req, 'data-f': 'is_required' });
            card.appendChild(el('div', { class: 'form-check mb-2' }, [cb, el('label', { class: 'form-check-label', text: 'Обязательный вопрос' })]));
        } else {
            card.appendChild(hidden(`${p}[is_required]`, req ? '1' : '0')).setAttribute('data-f', 'is_required');
            card.appendChild(el('div', { class: 'small text-muted mb-2', text: req ? 'Обязательный' : 'Необязательный' }));
        }
        const reqErr = errorFor(`${k}.is_required`); if (reqErr) card.appendChild(reqErr);

        const type = q.type || 'single';
        if (type === 'multiple') {
            ['min_choices', 'max_choices'].forEach(f => {
                const input = el('input', { type: 'number', name: `${p}[${f}]`, class: 'form-control', value: q[f] ?? (f === 'min_choices' ? 1 : 2), 'data-f': f, min: 1, max: 6 });
                if (!full) input.readOnly = true;
                card.appendChild(field(f === 'min_choices' ? 'Минимум выбранных (min)' : 'Максимум выбранных (max)', input, `${k}.${f}`));
            });
        }
        if (type === 'scale') {
            const s = el('select', { name: `${p}[scale_max]`, class: 'form-select', 'data-f': 'scale_max' });
            [5, 10].forEach(n => s.appendChild(el('option', { value: n, text: '1 – ' + n })));
            s.value = q.scale_max || 5;
            if (!full) { card.appendChild(hidden(`${p}[scale_max]`, s.value)).setAttribute('data-f', 'scale_max'); card.appendChild(el('div', { class: 'small text-muted', text: 'Шкала 1 – ' + s.value })); }
            else card.appendChild(field('Шкала', s, `${k}.scale_max`));
        }

        if (type === 'single' || type === 'multiple') {
            const box = el('div', { class: 'ms-3' }, [el('div', { class: 'small fw-bold mb-1', text: 'Варианты ответа (2–6)' })]);
            const optErr = errorFor(`${k}.options`); if (optErr) box.appendChild(optErr);
            const options = q.options && q.options.length ? q.options : (full ? [{ text: '' }, { text: '' }] : []);
            options.forEach((o, j) => {
                const row = el('div', { class: 'option-row input-group input-group-sm mb-1' });
                const oid = hidden(`${p}[options][${j}][id]`, o.id); oid.setAttribute('data-f', 'oid');
                row.appendChild(oid);
                const input = el('input', { name: `${p}[options][${j}][text]`, class: 'form-control', value: o.text, 'data-f': 'otext', maxlength: 128 });
                row.appendChild(input);
                if (full) row.appendChild(btn('×', () => { collect(); questions[i].options.splice(j, 1); render(); }, 'btn-outline-danger'));
                box.appendChild(row);
                const e = errorFor(`${k}.options.${j}.text`);
                if (e) { input.classList.add('is-invalid'); box.appendChild(e); }
            });
            if (full) box.appendChild(btn('+ вариант', () => { collect(); questions[i].options.push({ text: '' }); render(); }, 'btn-outline-secondary btn-sm'));
            card.appendChild(box);
        }
        return card;
    }

    function btn(text, onClick, cls) {
        const b = el('button', { type: 'button', class: 'btn ' + (cls || 'btn-outline-secondary'), text: text });
        b.addEventListener('click', onClick);
        return b;
    }

    function move(i, d) {
        collect();
        const j = i + d;
        if (j < 0 || j >= questions.length) return;
        [questions[i], questions[j]] = [questions[j], questions[i]];
        render();
    }

    const add = document.getElementById('add-question');
    if (add) add.addEventListener('click', () => {
        collect();
        questions.push({ type: 'single', text: '', is_required: true, options: [{ text: '' }, { text: '' }] });
        render();
    });

    if (questions.length === 0 && full) questions.push({ type: 'single', text: '', is_required: true, options: [{ text: '' }, { text: '' }] });
    render();
})();
</script>
@endsection
