<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Support\Plural;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        // withCount — один подзапрос COUNT, без N+1; мягко удалённые опросы не считаются
        $categories = Category::withCount('polls')->orderBy('title')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Категория создана.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Категория сохранена.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $count = $category->polls()->withTrashed()->count(); // включая удалённые
        if ($count > 0) {
            return back()->with('error', 'Нельзя удалить категорию: в ней '.Plural::ru($count, 'опрос', 'опроса', 'опросов').' (включая удалённые).');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Категория удалена.');
    }
}
