<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Models\PollResponse;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResponseController extends Controller
{
    public function index(Request $request, int $pollId): View
    {
        $poll = Poll::withTrashed()->with(['questions', 'shortLinks' => fn ($q) => $q->withTrashed()])->findOrFail($pollId);
        Gate::authorize('view', $poll);

        $responses = $this->filteredQuery($poll, $request)
            ->with(['shortLink', 'answers.selectedOptions'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.responses.index', compact('poll', 'responses'));
    }

    public function toggleExclude(Poll $poll, PollResponse $response): RedirectResponse
    {
        Gate::authorize('excludeResponse', $poll);

        if ($response->poll_id !== $poll->id) {
            abort(404);
        }

        $response->update(['is_excluded' => !$response->is_excluded]);

        return redirect()
            ->back()
            ->with('success', $response->is_excluded ? 'Прохождение исключено из статистики.' : 'Прохождение возвращено в статистику.');
    }

    public function export(Request $request, int $pollId): StreamedResponse
    {
        $poll = Poll::withTrashed()->with('questions')->findOrFail($pollId);
        Gate::authorize('exportResponses', $poll);

        $questions = $poll->questions;
        $tz = config('app.display_timezone', 'Asia/Almaty');
        $filename = "poll_{$poll->id}_responses_" . now($tz)->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($poll, $questions, $request, $tz) {
            DB::disableQueryLog();

            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $headers = ['ID', 'Дата и время', 'Короткая ссылка', 'IP', 'User-Agent', 'Длительность', 'Подозрительное', 'Исключено'];
            foreach ($questions as $q) {
                $headers[] = $q->text;
            }
            fputcsv($handle, $headers, ';');

            $this->filteredQuery($poll, $request)
                ->with(['shortLink', 'answers.selectedOptions'])
                ->chunkById(500, function ($chunk) use ($handle, $questions, $tz) {
                    foreach ($chunk as $response) {
                        $answersByQ = $response->answers->keyBy('question_id');

                        $linkLabel = $response->shortLink
                            ? ($response->shortLink->name . ' (' . $response->shortLink->code . ')' . ($response->shortLink->trashed() ? ' [удалена]' : ''))
                            : 'Ссылка удалена';

                        $row = [
                            $response->id,
                            $response->submitted_at->copy()->setTimezone($tz)->format('Y-m-d H:i:s'),
                            $linkLabel,
                            $response->ip_address,
                            $response->user_agent,
                            $response->formattedDuration(),
                            $response->is_suspicious ? 'Да' : 'Нет',
                            $response->is_excluded ? 'Да' : 'Нет',
                        ];

                        foreach ($questions as $q) {
                            $ans = $answersByQ->get($q->id);
                            if (!$ans) {
                                $row[] = '';
                                continue;
                            }

                            if ($ans->selectedOptions->isNotEmpty()) {
                                $row[] = $ans->selectedOptions->pluck('option_text_snapshot')->implode(' | ');
                            } elseif ($ans->scale_value !== null) {
                                $row[] = (string) $ans->scale_value;
                            } else {
                                $row[] = (string) ($ans->text_value ?? '');
                            }
                        }

                        fputcsv($handle, $row, ';');
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(Poll $poll, Request $request): Builder
    {
        $query = PollResponse::query()->where('poll_id', $poll->id);

        if ($request->filled('short_link_id')) {
            $query->where('short_link_id', (int) $request->input('short_link_id'));
        }

        $tz = config('app.display_timezone', 'Asia/Almaty');
        if ($request->filled('date_from')) {
            $fromUtc = Carbon::parse($request->input('date_from'), $tz)->startOfDay()->utc();
            $query->where('submitted_at', '>=', $fromUtc);
        }
        if ($request->filled('date_to')) {
            $toUtc = Carbon::parse($request->input('date_to'), $tz)->endOfDay()->utc();
            $query->where('submitted_at', '<=', $toUtc);
        }

        if ($request->boolean('suspicious_only')) {
            $query->where('is_suspicious', true);
        }

        return $query;
    }
}
