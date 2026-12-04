<?php

use App\Http\Controllers\Admin\ApiTokenController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\PollController;
use App\Http\Controllers\Admin\ResponseController;
use App\Http\Controllers\Admin\ShortLinkController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\PublicPollController;
use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Poll;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login']);
    });

    // всё остальное — только для авторизованных; права проверяет middleware can: (Policy)
    // ещё ДО валидации, поэтому аналитик получает 403 на любой изменяющий маршрут
    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::redirect('/', '/admin/polls')->name('home');

        // категории
        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index')->can('viewAny', Category::class);
        Route::get('categories/create', [CategoryController::class, 'create'])->name('categories.create')->can('create', Category::class);
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store')->can('create', Category::class);
        Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit')->can('update', 'category');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update')->can('update', 'category');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy')->can('delete', 'category');

        // опросы
        Route::get('polls', [PollController::class, 'index'])->name('polls.index')->can('viewAny', Poll::class);
        Route::get('polls/trashed', [PollController::class, 'trashed'])->name('polls.trashed')->can('viewAny', Poll::class);
        Route::get('polls/create', [PollController::class, 'create'])->name('polls.create')->can('create', Poll::class);
        Route::post('polls', [PollController::class, 'store'])->name('polls.store')->can('create', Poll::class);
        Route::get('polls/{poll}/edit', [PollController::class, 'edit'])->name('polls.edit')->can('update', 'poll');
        Route::put('polls/{poll}', [PollController::class, 'update'])->name('polls.update')->can('update', 'poll');
        Route::delete('polls/{poll}', [PollController::class, 'destroy'])->name('polls.destroy')->can('delete', 'poll');
        Route::post('polls/{poll}/copy', [PollController::class, 'copy'])->name('polls.copy')->can('copy', 'poll');
        Route::post('polls/{poll}/status', [PollController::class, 'changeStatus'])->name('polls.status')->can('changeStatus', 'poll');

        // короткие ссылки
        Route::get('polls/{poll}/links', [ShortLinkController::class, 'index'])->name('polls.links.index')->can('manageLinks', 'poll');
        Route::post('polls/{poll}/links', [ShortLinkController::class, 'store'])->name('polls.links.store')->can('manageLinks', 'poll');
        Route::post('links/{link}/toggle', [ShortLinkController::class, 'toggle'])->name('links.toggle')->can('update', 'link');
        Route::delete('links/{link}', [ShortLinkController::class, 'destroy'])->name('links.destroy')->can('delete', 'link');

        // ответы, экспорт, статистика — доступны и для удалённых опросов (только просмотр)
        Route::get('polls/{poll}/responses', [ResponseController::class, 'index'])->name('polls.responses')->can('viewResponses', 'poll')->withTrashed();
        Route::get('polls/{poll}/responses/export', [ResponseController::class, 'export'])->name('polls.export')->can('export', 'poll')->withTrashed();
        Route::post('responses/{response}/exclude', [ResponseController::class, 'toggleExcluded'])->name('responses.exclude')->can('exclude', 'response');
        Route::get('polls/{poll}/stats', [StatsController::class, 'show'])->name('polls.stats')->can('viewStats', 'poll')->withTrashed();

        // журнал
        Route::get('audit', [AuditController::class, 'index'])->name('audit.index')->can('viewAny', AuditLog::class);

        // API-токены
        Route::get('tokens', [ApiTokenController::class, 'index'])->name('tokens.index')->can('viewAny', ApiToken::class);
        Route::post('tokens', [ApiTokenController::class, 'store'])->name('tokens.store')->can('create', ApiToken::class);
        Route::delete('tokens/{token}', [ApiTokenController::class, 'destroy'])->name('tokens.destroy')->can('delete', 'token');
    });
});

// публичная страница опроса — регистрируется последней, чтобы не перехватывать /admin
Route::get('/{code}', [PublicPollController::class, 'show'])
    ->where('code', '[A-Za-z0-9_-]{1,64}')
    ->middleware('poll.access')
    ->name('public.show');

Route::post('/{code}', [PublicPollController::class, 'submit'])
    ->where('code', '[A-Za-z0-9_-]{1,64}')
    ->middleware(['throttle:poll-submit', 'poll.access'])
    ->name('public.submit');
