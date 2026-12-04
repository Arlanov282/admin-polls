<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePollRequest;
use App\Http\Requests\Admin\UpdatePollRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Services\PollCopyService;
use App\Services\PollService;
use App\Support\Tz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PollController extends Controller
{
    public function __construct(private PollService $polls, private PollCopyService $copier) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_keys(Poll::STATUSES))],
            'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(['created_at', 'responses_count'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $polls = Poll::query()
            ->with('category')
            ->withCount('responses')
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where('title', 'like', '%'.$v.'%')) // параметр биндится, без конкатенации в SQL
            ->orderBy($filters['sort'] ?? 'created_at', $filters['dir'] ?? 'desc')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString(); // фильтры сохраняются при переходе по страницам

        return view('admin.polls.index', [
            'polls' => $polls,
            'categories' => Category::orderBy('title')->get(),
            'filters' => $filters,
        ]);
    }

    public function trashed(): View
    {
        $polls = Poll::onlyTrashed()->with('category')->withCount('responses')->latest('deleted_at')->paginate(10);

        return view('admin.polls.trashed', compact('polls'));
    }

    public function create(): View
    {
        return $this->form(new Poll, Poll::EDIT_FULL);
    }

    public function store(StorePollRequest $request): RedirectResponse
    {
        $poll = $this->polls->create($request->validated());

        return redirect()->route('admin.polls.edit', $poll)->with('success', 'Опрос создан (черновик).');
    }

    public function edit(Poll $poll): View
    {
        return $this->form($poll, $poll->editLevel());
    }

    public function update(UpdatePollRequest $request, Poll $poll): RedirectResponse
    {
        $this->polls->update($poll, $request->validated());

        return redirect()->route('admin.polls.edit', $poll)->with('success', 'Опрос сохранён.');
    }

    public function copy(Poll $poll): RedirectResponse
    {
        $copy = $this->copier->copy($poll);

        return redirect()->route('admin.polls.edit', $copy)->with('success', 'Создана копия «'.$copy->title.'».');
    }

    public function changeStatus(Request $request, Poll $poll): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Poll::STATUSES))]]);
        $this->polls->changeStatus($poll, $data['status']);

        return back()->with('success', 'Статус изменён: '.$poll->statusLabel().'.');
    }

    public function destroy(Poll $poll): RedirectResponse
    {
        $poll->delete(); // мягкое удаление

        return redirect()->route('admin.polls.index')->with('success', 'Опрос удалён.');
    }

    private function form(Poll $poll, string $level): View
    {
        $questions = $poll->exists
            ? $poll->questions()->with('options')->get()->map(fn ($q) => [
                'id' => $q->id,
                'type' => $q->type,
                'text' => $q->text,
                'is_required' => $q->is_required,
                'min_choices' => $q->min_choices,
                'max_choices' => $q->max_choices,
                'scale_max' => $q->scale_max,
                'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->all(),
            ])->all()
            : [];

        return view('admin.polls.form', [
            'poll' => $poll,
            'level' => $level,
            'categories' => Category::orderBy('title')->get(),
            // при ошибке валидации берём то, что ввёл пользователь (включая новые вопросы)
            'formQuestions' => old('questions', $questions),
            'startsAt' => old('starts_at', Tz::input($poll->starts_at)),
            'endsAt' => old('ends_at', Tz::input($poll->ends_at)),
        ]);
    }
}
