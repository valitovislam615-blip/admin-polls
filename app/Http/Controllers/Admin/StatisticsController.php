<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Services\PollStatisticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    public function __construct(private readonly PollStatisticsService $statisticsService)
    {
    }

    public function show(Request $request, int $pollId): View
    {
        $poll = Poll::withTrashed()->with(['shortLinks' => fn ($q) => $q->withTrashed()])->findOrFail($pollId);
        Gate::authorize('view', $poll);

        $stats = $this->statisticsService->getStatistics($poll, $request->only([
            'short_link_id',
            'date_from',
            'date_to',
        ]));

        return view('admin.stats.show', compact('poll', 'stats'));
    }
}
