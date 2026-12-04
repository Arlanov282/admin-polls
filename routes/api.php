<?php

use App\Http\Controllers\Api\PollStatsController;
use Illuminate\Support\Facades\Route;

// сначала проверка токена (401), затем лимит на токен (429), затем поиск опроса (404)
Route::get('/polls/{poll}/stats', [PollStatsController::class, 'show'])
    ->whereNumber('poll')
    ->middleware(['api.token', 'throttle:api-stats']);
