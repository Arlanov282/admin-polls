<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Services\PollStatsService;
use Illuminate\Http\JsonResponse;

class PollStatsController extends Controller
{
    public function show(int $poll, PollStatsService $stats): JsonResponse
    {
        // поиск в контроллере (а не route binding), чтобы 401 проверялся раньше 404
        $model = Poll::find($poll); // мягко удалённые не находятся → 404
        if (! $model) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        return response()->json($stats->build($model));
    }
}
