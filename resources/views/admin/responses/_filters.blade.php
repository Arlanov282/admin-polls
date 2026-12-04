<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="link" class="form-select">
            <option value="">Все ссылки</option>
            @foreach ($links as $l)
                <option value="{{ $l->id }}" @selected(($filters['link'] ?? '') == $l->id)>{{ $l->name }} ({{ $l->code }}){{ $l->trashed() ? ' — удалена' : '' }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control" title="с"></div>
    <div class="col-md-2"><input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control" title="по"></div>
    @if (! empty($withSuspicious))
        <div class="col-md-2 form-check d-flex align-items-center gap-2">
            <input type="checkbox" name="suspicious" value="1" class="form-check-input" id="susp" @checked(! empty($filters['suspicious']))>
            <label for="susp" class="form-check-label">Только подозрительные</label>
        </div>
    @endif
    <div class="col-md-2"><button class="btn btn-secondary w-100">Применить</button></div>
</form>
