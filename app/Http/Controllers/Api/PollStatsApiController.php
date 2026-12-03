<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Services\PollStatisticsService;
use Illuminate\Http\JsonResponse;

class PollStatsApiController extends Controller
{
    public function __construct(private readonly PollStatisticsService $statisticsService)
    {
    }

    public function show(int $pollId): JsonResponse
    {
        $poll = Poll::find($pollId);

        if (!$poll) {
            return response()->json(['message' => 'Poll not found'], 404);
        }

        $stats = $this->statisticsService->getStatistics($poll);

        return response()->json($stats, 200);
    }
}
