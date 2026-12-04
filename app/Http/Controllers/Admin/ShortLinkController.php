<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShortLinkRequest;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Services\ShortLinkGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class ShortLinkController extends Controller
{
    public function __construct(private ShortLinkGenerator $generator) {}

    public function index(Poll $poll): View
    {
        $links = $poll->shortLinks()->latest()->get();

        return view('admin.links.index', compact('poll', 'links'));
    }

    public function store(ShortLinkRequest $request, Poll $poll): RedirectResponse
    {
        try {
            $link = $this->generator->create($poll, $request->validated());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // flash живёт один запрос: после обновления страницы уведомление исчезнет
        return redirect()->route('admin.polls.links.index', $poll)
            ->with('success', 'Ссылка создана: '.$link->url());
    }

    public function toggle(ShortLink $link): RedirectResponse
    {
        $link->is_active = ! $link->is_active;
        $link->save();

        return back()->with('success', $link->is_active ? 'Ссылка активирована.' : 'Ссылка деактивирована.');
    }

    public function destroy(ShortLink $link): RedirectResponse
    {
        $link->delete(); // строка остаётся (soft delete), ответы не теряются, код не выдаётся повторно

        return back()->with('success', 'Ссылка удалена.');
    }
}
