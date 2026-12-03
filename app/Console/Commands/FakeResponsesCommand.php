<?php

namespace App\Console\Commands;

use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\ResponseAnswerOption;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FakeResponsesCommand extends Command
{
    protected $signature = 'polls:fake-responses {poll : ID опроса} {count : Количество прохождений}';
    protected $description = 'Генерирует корректные случайные прохождения опроса для тестирования экспорта и статистики';

    public function handle(): int
    {
        $poll = Poll::with(['questions.options', 'shortLinks'])->find($this->argument('poll'));
        if (!$poll) {
            $this->error('Опрос не найден.');
            return self::FAILURE;
        }

        $count = max(1, (int) $this->argument('count'));
        $linkIds = $poll->shortLinks->pluck('id')->all();
        $questions = $poll->questions;
        $totalQuestions = $questions->count();
        $threshold = (int) config('app.suspicious_seconds_per_question', 2) * $totalQuestions;

        DB::disableQueryLog();
        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $batchSize = 200;
        for ($offset = 0; $offset < $count; $offset += $batchSize) {
            $limit = min($batchSize, $count - $offset);

            DB::transaction(function () use ($poll, $questions, $linkIds, $threshold, $limit, $bar) {
                for ($i = 0; $i < $limit; $i++) {
                    $duration = random_int(1, max(5, $threshold * 4));
                    $linkId = !empty($linkIds) ? $linkIds[array_rand($linkIds)] : null;

                    $response = PollResponse::create([
                        'poll_id' => $poll->id,
                        'short_link_id' => $linkId,
                        'ip_address' => '192.168.' . random_int(0, 255) . '.' . random_int(1, 254),
                        'user_agent' => 'Mozilla/5.0 (FakeGenerator/1.0)',
                        'submitted_at' => now()->subMinutes(random_int(0, 60 * 24 * 30)),
                        'duration_seconds' => $duration,
                        'is_suspicious' => $duration < $threshold,
                        'is_excluded' => false,
                    ]);

                    $visible = [];
                    $selectedSingle = [];

                    foreach ($questions as $q) {
                        $isVisible = true;
                        if ($q->condition_question_id !== null) {
                            $isVisible = ($visible[$q->condition_question_id] ?? false)
                                && (($selectedSingle[$q->condition_question_id] ?? null) === (int) $q->condition_option_id);
                        }
                        $visible[$q->id] = $isVisible;
                        if (!$isVisible) {
                            continue;
                        }

                        if (!$q->is_required && random_int(1, 5) === 1) {
                            continue;
                        }

                        if ($q->type === Question::TYPE_SINGLE) {
                            $opts = $q->options;
                            if ($opts->isEmpty()) {
                                continue;
                            }
                            $chosen = $opts->random();
                            $selectedSingle[$q->id] = (int) $chosen->id;

                            $ans = ResponseAnswer::create([
                                'poll_response_id' => $response->id,
                                'question_id' => $q->id,
                                'question_text_snapshot' => $q->text,
                            ]);
                            ResponseAnswerOption::create([
                                'response_answer_id' => $ans->id,
                                'question_option_id' => $chosen->id,
                                'option_text_snapshot' => $chosen->text,
                            ]);
                        } elseif ($q->type === Question::TYPE_MULTIPLE) {
                            $opts = $q->options;
                            if ($opts->isEmpty()) {
                                continue;
                            }
                            $pickCount = random_int($q->min_choices ?? 1, min($q->max_choices ?? $opts->count(), $opts->count()));
                            $chosenList = $opts->random($pickCount);

                            $ans = ResponseAnswer::create([
                                'poll_response_id' => $response->id,
                                'question_id' => $q->id,
                                'question_text_snapshot' => $q->text,
                            ]);
                            foreach ($chosenList as $chosen) {
                                ResponseAnswerOption::create([
                                    'response_answer_id' => $ans->id,
                                    'question_option_id' => $chosen->id,
                                    'option_text_snapshot' => $chosen->text,
                                ]);
                            }
                        } elseif ($q->type === Question::TYPE_SCALE) {
                            ResponseAnswer::create([
                                'poll_response_id' => $response->id,
                                'question_id' => $q->id,
                                'question_text_snapshot' => $q->text,
                                'scale_value' => random_int(1, (int) $q->scale_max),
                            ]);
                        } elseif ($q->type === Question::TYPE_TEXT) {
                            ResponseAnswer::create([
                                'poll_response_id' => $response->id,
                                'question_id' => $q->id,
                                'question_text_snapshot' => $q->text,
                                'text_value' => 'Тестовый отзыв #' . random_int(1000, 9999),
                            ]);
                        }
                    }

                    $bar->advance();
                }
            });
        }

        $bar->finish();
        $this->newLine();
        $this->info("Сгенерировано {$count} прохождений для опроса #{$poll->id}.");

        return self::SUCCESS;
    }
}
