<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Question;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PollStatisticsService
{
    public function getStatistics(Poll $poll, array $filters = []): array
    {
        $poll->loadMissing('questions.options');

        $baseQuery = function () use ($poll, $filters): Builder {
            $q = DB::table('poll_responses')
                ->where('poll_id', $poll->id)
                ->where('is_excluded', false);

            if (!empty($filters['short_link_id'])) {
                $q->where('short_link_id', (int) $filters['short_link_id']);
            }

            $tz = config('app.display_timezone', 'Asia/Almaty');
            if (!empty($filters['date_from'])) {
                $fromUtc = Carbon::parse($filters['date_from'], $tz)->startOfDay()->utc();
                $q->where('submitted_at', '>=', $fromUtc);
            }
            if (!empty($filters['date_to'])) {
                $toUtc = Carbon::parse($filters['date_to'], $tz)->endOfDay()->utc();
                $q->where('submitted_at', '<=', $toUtc);
            }

            return $q;
        };

        // Query 1: Total non-excluded responses matching filters
        $totalResponses = (int) $baseQuery()->count();

        // Query 2: Answered count per question
        $answeredCounts = $baseQuery()
            ->join('response_answers as ra', 'ra.poll_response_id', '=', 'poll_responses.id')
            ->select('ra.question_id', DB::raw('COUNT(*) as answered_count'))
            ->groupBy('ra.question_id')
            ->pluck('answered_count', 'question_id');

        // Query 3: Option counts for all single/multiple questions
        $optionCountsRaw = $baseQuery()
            ->join('response_answers as ra', 'ra.poll_response_id', '=', 'poll_responses.id')
            ->join('response_answer_options as rao', 'rao.response_answer_id', '=', 'ra.id')
            ->select('ra.question_id', 'rao.question_option_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('ra.question_id', 'rao.question_option_id')
            ->get();

        $optionCounts = [];
        foreach ($optionCountsRaw as $row) {
            $optionCounts[(int) $row->question_id][(int) $row->question_option_id] = (int) $row->cnt;
        }

        // Query 4: Scale distribution for all scale questions
        $scaleRaw = $baseQuery()
            ->join('response_answers as ra', 'ra.poll_response_id', '=', 'poll_responses.id')
            ->whereNotNull('ra.scale_value')
            ->select('ra.question_id', 'ra.scale_value', DB::raw('COUNT(*) as cnt'))
            ->groupBy('ra.question_id', 'ra.scale_value')
            ->get();

        $scaleDistributions = [];
        foreach ($scaleRaw as $row) {
            $scaleDistributions[(int) $row->question_id][(int) $row->scale_value] = (int) $row->cnt;
        }

        // Query 5: Latest 10 text answers per text question (single SQL query with window function)
        $sub = $baseQuery()
            ->join('response_answers as ra', 'ra.poll_response_id', '=', 'poll_responses.id')
            ->whereNotNull('ra.text_value')
            ->select(
                'ra.question_id',
                'ra.text_value',
                'poll_responses.submitted_at',
                DB::raw('ROW_NUMBER() OVER (PARTITION BY ra.question_id ORDER BY ra.id DESC) as rn')
            );

        $latestTextRaw = DB::query()
            ->fromSub($sub, 'ranked_texts')
            ->where('rn', '<=', 10)
            ->orderBy('rn')
            ->get();

        $latestTexts = [];
        foreach ($latestTextRaw as $row) {
            $latestTexts[(int) $row->question_id][] = $row->text_value;
        }

        $questionsStats = [];
        foreach ($poll->questions as $question) {
            $answered = (int) ($answeredCounts[$question->id] ?? 0);
            $skipped = !$question->is_required ? max(0, $totalResponses - $answered) : null;

            $item = [
                'id' => $question->id,
                'type' => $question->type,
                'text' => $question->text,
                'is_required' => $question->is_required,
                'answered' => $answered,
                'skipped' => $skipped,
            ];

            if ($question->type === Question::TYPE_SINGLE) {
                $counts = [];
                foreach ($question->options as $opt) {
                    $counts[] = $optionCounts[$question->id][$opt->id] ?? 0;
                }
                $percents = $this->largestRemainderPercents($counts);

                $optionsList = [];
                foreach ($question->options->values() as $idx => $opt) {
                    $optionsList[] = [
                        'id' => $opt->id,
                        'text' => $opt->text,
                        'count' => $counts[$idx],
                        'percent' => $percents[$idx],
                    ];
                }
                $item['options'] = $optionsList;
            } elseif ($question->type === Question::TYPE_MULTIPLE) {
                $optionsList = [];
                foreach ($question->options as $opt) {
                    $cnt = $optionCounts[$question->id][$opt->id] ?? 0;
                    $percent = $answered > 0 ? (int) round(($cnt / $answered) * 100) : 0;
                    $optionsList[] = [
                        'id' => $opt->id,
                        'text' => $opt->text,
                        'count' => $cnt,
                        'percent' => $percent,
                    ];
                }
                $item['options'] = $optionsList;
            } elseif ($question->type === Question::TYPE_SCALE) {
                $dist = [];
                $sum = 0;
                $totalScale = 0;
                for ($v = 1; $v <= (int) $question->scale_max; $v++) {
                    $cnt = $scaleDistributions[$question->id][$v] ?? 0;
                    $dist[(string) $v] = $cnt;
                    $sum += $v * $cnt;
                    $totalScale += $cnt;
                }

                $item['scale_max'] = (int) $question->scale_max;
                $item['distribution'] = $dist;
                $item['average'] = $totalScale > 0 ? round($sum / $totalScale, 2) : 0.0;
                $item['median'] = $this->medianFromDistribution($dist, $totalScale);
            } elseif ($question->type === Question::TYPE_TEXT) {
                $item['latest_answers'] = $latestTexts[$question->id] ?? [];
            }

            $questionsStats[] = $item;
        }

        return [
            'poll' => [
                'id' => $poll->id,
                'title' => $poll->title,
                'status' => $poll->status,
                'responses_count' => $totalResponses,
            ],
            'questions' => $questionsStats,
        ];
    }

    /**
     * Largest Remainder Method (Hare-Niemeyer).
     * Guarantees sum of integer percents == 100 when sum(counts) > 0.
     * Ties on remainder are broken by smaller sort_order (array index).
     */
    public function largestRemainderPercents(array $counts): array
    {
        $total = array_sum($counts);
        if ($total <= 0) {
            return array_fill(0, count($counts), 0);
        }

        $floors = [];
        $remainders = [];

        foreach ($counts as $idx => $count) {
            $exact = ($count * 100) / $total;
            $floor = (int) floor($exact);
            $floors[$idx] = $floor;
            $remainders[] = [
                'idx' => $idx,
                'rem' => $exact - $floor,
            ];
        }

        $deficit = 100 - array_sum($floors);

        usort($remainders, function (array $a, array $b): int {
            if (abs($b['rem'] - $a['rem']) > 1e-12) {
                return $b['rem'] <=> $a['rem'];
            }
            return $a['idx'] <=> $b['idx'];
        });

        for ($i = 0; $i < $deficit; $i++) {
            $floors[$remainders[$i]['idx']]++;
        }

        return $floors;
    }

    private function medianFromDistribution(array $dist, int $total): float|int
    {
        if ($total <= 0) {
            return 0;
        }

        $mid1 = (int) floor(($total + 1) / 2);
        $mid2 = (int) ceil(($total + 1) / 2);

        $cum = 0;
        $val1 = null;
        $val2 = null;

        foreach ($dist as $value => $count) {
            $cum += $count;
            if ($val1 === null && $cum >= $mid1) {
                $val1 = (int) $value;
            }
            if ($val2 === null && $cum >= $mid2) {
                $val2 = (int) $value;
                break;
            }
        }

        if ($val1 === $val2) {
            return $val1;
        }

        return round(($val1 + $val2) / 2, 2);
    }

    public static function pluralizeAnswers(int $count): string
    {
        $mod100 = $count % 100;
        if ($mod100 >= 11 && $mod100 <= 14) {
            return "{$count} ответов";
        }

        return match ($count % 10) {
            1 => "{$count} ответ",
            2, 3, 4 => "{$count} ответа",
            default => "{$count} ответов",
        };
    }
}
