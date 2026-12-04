<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResponseFilterRequest;
use App\Models\Poll;
use App\Services\PollStatsService;
use App\Services\ResponseFilter;
use Illuminate\View\View;

class StatsController extends Controller
{
    public function show(ResponseFilterRequest $request, Poll $poll, PollStatsService $stats): View
    {
        $data = $request->safe()->except('suspicious');

        return view('admin.stats.show', [
            'poll' => $poll,
            'stats' => $stats->build($poll, ResponseFilter::fromArray($data)),
            'requiredMap' => $poll->questions()->pluck('is_required', 'id'),
            'links' => $poll->shortLinks()->withTrashed()->get(),
            'filters' => $data,
        ]);
    }
}
