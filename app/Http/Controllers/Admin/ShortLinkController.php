<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShortLinkRequest;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Services\ShortLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShortLinkController extends Controller
{
    public function __construct(private readonly ShortLinkService $shortLinkService)
    {
    }

    public function index(Poll $poll): View
    {
        Gate::authorize('view', $poll);

        $links = $poll->shortLinks()
            ->orderByDesc('created_at')
            ->get();

        return view('admin.links.index', compact('poll', 'links'));
    }

    public function store(ShortLinkRequest $request, Poll $poll): RedirectResponse
    {
        Gate::authorize('manageLinks', $poll);

        $link = $this->shortLinkService->createForPoll($poll, $request->validated());
        $fullUrl = url('/' . $link->code);

        return redirect()
            ->route('admin.polls.links.index', $poll)
            ->with('success', 'Короткая ссылка создана.')
            ->with('created_link_url', $fullUrl);
    }

    public function toggle(Poll $poll, ShortLink $link): RedirectResponse
    {
        Gate::authorize('manageLinks', $poll);

        if ($link->poll_id !== $poll->id) {
            abort(404);
        }

        $link->update(['is_active' => !$link->is_active]);

        return redirect()
            ->route('admin.polls.links.index', $poll)
            ->with('success', $link->is_active ? 'Ссылка активирована.' : 'Ссылка деактивирована.');
    }

    public function destroy(Poll $poll, ShortLink $link): RedirectResponse
    {
        Gate::authorize('manageLinks', $poll);

        if ($link->poll_id !== $poll->id) {
            abort(404);
        }

        $link->delete();

        return redirect()
            ->route('admin.polls.links.index', $poll)
            ->with('success', 'Короткая ссылка удалена.');
    }
}
