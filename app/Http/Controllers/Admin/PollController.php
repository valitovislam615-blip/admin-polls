<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PollRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Services\PollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PollController extends Controller
{
    public function __construct(private readonly PollService $pollService)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Poll::class);

        $query = Poll::query()
            ->with('category')
            ->withCount('responses');

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], trim($request->input('search')));
            $query->where('title', 'like', "%{$escaped}%");
        }

        $sort = $request->input('sort', 'created_at');
        $direction = $request->input('direction', 'desc') === 'asc' ? 'asc' : 'desc';

        if ($sort === 'responses_count') {
            $query->orderBy('responses_count', $direction);
        } else {
            $query->orderBy('created_at', $direction);
        }

        $polls = $query->paginate(10)->withQueryString();
        $categories = Category::orderBy('title')->get();

        return view('admin.polls.index', compact('polls', 'categories'));
    }

    public function deleted(): View
    {
        Gate::authorize('viewAny', Poll::class);

        $polls = Poll::onlyTrashed()
            ->with('category')
            ->withCount('responses')
            ->orderByDesc('deleted_at')
            ->paginate(10);

        return view('admin.polls.deleted', compact('polls'));
    }

    public function create(): View
    {
        Gate::authorize('create', Poll::class);

        $categories = Category::orderBy('title')->get();

        return view('admin.polls.create', compact('categories'));
    }

    public function store(PollRequest $request): RedirectResponse
    {
        Gate::authorize('create', Poll::class);

        $poll = $this->pollService->createPoll($request->validated());

        return redirect()
            ->route('admin.polls.edit', $poll)
            ->with('success', 'Опрос успешно создан.');
    }

    public function edit(Poll $poll): View
    {
        Gate::authorize('update', $poll);

        $poll->load(['questions.options', 'category']);
        $hasResponses = $poll->responses()->exists();
        $categories = Category::orderBy('title')->get();

        return view('admin.polls.edit', compact('poll', 'hasResponses', 'categories'));
    }

    public function update(PollRequest $request, Poll $poll): RedirectResponse
    {
        Gate::authorize('update', $poll);

        $this->pollService->updatePoll($poll, $request->validated());

        return redirect()
            ->route('admin.polls.edit', $poll)
            ->with('success', 'Опрос успешно обновлён.');
    }

    public function changeStatus(Request $request, Poll $poll): RedirectResponse
    {
        Gate::authorize('update', $poll);

        $validated = $request->validate([
            'status' => ['required', 'in:draft,published,closed'],
        ]);

        $this->pollService->changeStatus($poll, $validated['status']);

        return redirect()
            ->back()
            ->with('success', 'Статус опроса успешно обновлён.');
    }

    public function copy(Poll $poll): RedirectResponse
    {
        Gate::authorize('copy', $poll);

        $copy = $this->pollService->copyPoll($poll);

        return redirect()
            ->route('admin.polls.edit', $copy)
            ->with('success', 'Опрос успешно скопирован.');
    }

    public function destroy(Poll $poll): RedirectResponse
    {
        Gate::authorize('delete', $poll);

        $poll->delete();

        return redirect()
            ->route('admin.polls.index')
            ->with('success', 'Опрос успешно удалён.');
    }
}
