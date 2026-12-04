@extends('layouts.admin')
@section('title', 'Категории')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3">Категории</h1>
    <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">Добавить категорию</a>
</div>
<table class="table table-bordered bg-white">
    <thead><tr><th>Заголовок</th><th>Опросов</th><th></th></tr></thead>
    <tbody>
    @forelse ($categories as $category)
        <tr>
            <td>{{ $category->title }}</td>
            <td>{{ $category->polls_count }}</td>
            <td class="text-end">
                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary">Изменить</a>
                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="d-inline" onsubmit="return confirm('Удалить категорию?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">Удалить</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="3" class="text-muted">Категорий пока нет</td></tr>
    @endforelse
    </tbody>
</table>
@endsection
