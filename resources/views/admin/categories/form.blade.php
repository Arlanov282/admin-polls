@extends('layouts.admin')
@section('title', $category->exists ? 'Изменить категорию' : 'Новая категория')
@section('content')
<h1 class="h3 mb-3">{{ $category->exists ? 'Изменить категорию' : 'Новая категория' }}</h1>
<form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="card card-body" style="max-width: 500px">
    @csrf
    @if ($category->exists) @method('PUT') @endif
    <label class="form-label">Заголовок</label>
    <input name="title" value="{{ old('title', $category->title) }}" class="form-control @error('title') is-invalid @enderror">
    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="mt-3">
        <button class="btn btn-primary">Сохранить</button>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-link">Отмена</a>
    </div>
</form>
@endsection
