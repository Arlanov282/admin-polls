<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResponseFilterRequest;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Services\ResponseExportService;
use App\Services\ResponseFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResponseController extends Controller
{
    public function index(ResponseFilterRequest $request, Poll $poll): View
    {
        $filter = ResponseFilter::fromArray($request->validated());

        $responses = $filter->apply($poll->responses()->getQuery())
            ->with(['answers', 'shortLink'])
            ->latest('submitted_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.responses.index', [
            'poll' => $poll,
            'responses' => $responses,
            'questions' => $poll->questions()->get(),
            'links' => $poll->shortLinks()->withTrashed()->get(),
            'filters' => $request->validated(),
        ]);
    }

    public function export(ResponseFilterRequest $request, Poll $poll, ResponseExportService $export): StreamedResponse
    {
        return $export->stream($poll, ResponseFilter::fromArray($request->validated()));
    }

    public function toggleExcluded(PollResponse $response): RedirectResponse
    {
        $response->is_excluded = ! $response->is_excluded;
        $response->save();

        return back()->with('success', $response->is_excluded ? 'Прохождение исключено из статистики.' : 'Прохождение снова учитывается.');
    }
}
