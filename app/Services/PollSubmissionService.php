<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\ResponseAnswerOption;
use App\Models\ShortLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PollSubmissionService
{
    public const COMPLETED_COOKIE = 'polls_completed_links';
    public const CLICK_COOKIE = 'polls_recent_clicks';

    public function checkAccess(string $code, Request $request): array
    {
        $link = ShortLink::withTrashed()
            ->with(['poll' => fn ($q) => $q->withTrashed()->with(['category', 'questions.options'])])
            ->where('code', $code)
            ->first();

        // 1. Code does not exist or poll is draft -> 404
        if (!$link || !$link->poll || $link->poll->isDraft()) {
            return [
                'status' => 'not_found',
                'http_code' => 404,
                'message' => null,
                'link' => null,
                'poll' => null,
            ];
        }

        $poll = $link->poll;

        // 2. Link deleted or poll deleted -> 410
        if ($link->trashed() || $poll->trashed()) {
            return [
                'status' => 'gone',
                'http_code' => 410,
                'message' => 'Опрос больше не доступен',
                'link' => $link,
                'poll' => $poll,
            ];
        }

        // 3. Link deactivated or expired -> 403
        if (!$link->is_active || $link->isExpired()) {
            return [
                'status' => 'forbidden',
                'http_code' => 403,
                'message' => 'Ссылка недействительна',
                'link' => $link,
                'poll' => $poll,
            ];
        }

        // 4. Poll closed or outside period -> 403
        $now = now();
        $beforeStart = $poll->starts_at !== null && $now->lt($poll->starts_at);
        $afterEnd = $poll->ends_at !== null && $now->gt($poll->ends_at);

        if ($poll->isClosed() || $beforeStart || $afterEnd) {
            $startsAtFormatted = null;
            if ($beforeStart) {
                $startsAtFormatted = $poll->starts_at
                    ->copy()
                    ->setTimezone(config('app.display_timezone', 'Asia/Almaty'))
                    ->format('d.m.Y H:i');
            }

            return [
                'status' => 'forbidden',
                'http_code' => 403,
                'message' => 'Опрос не проводится',
                'starts_at_formatted' => $startsAtFormatted,
                'link' => $link,
                'poll' => $poll,
            ];
        }

        // 5. Link limit reached -> 403
        if ($link->isLimitReached()) {
            return [
                'status' => 'forbidden',
                'http_code' => 403,
                'message' => 'Лимит прохождений по ссылке исчерпан',
                'link' => $link,
                'poll' => $poll,
            ];
        }

        // 6. Browser already completed this poll via this link -> 200
        if ($this->hasCompletedLink($request, $link->id)) {
            return [
                'status' => 'already_completed',
                'http_code' => 200,
                'message' => 'Вы уже прошли этот опрос',
                'link' => $link,
                'poll' => $poll,
            ];
        }

        // 7. All checks passed -> 200
        return [
            'status' => 'ok',
            'http_code' => 200,
            'message' => null,
            'link' => $link,
            'poll' => $poll,
        ];
    }

    public function hasCompletedLink(Request $request, int $linkId): bool
    {
        $raw = $request->cookie(self::COMPLETED_COOKIE);
        if (!$raw) {
            return false;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return false;
        }

        return in_array($linkId, array_map('intval', $decoded), true);
    }

    public function updatedCompletedCookieValue(Request $request, int $linkId): string
    {
        $raw = $request->cookie(self::COMPLETED_COOKIE);
        $decoded = $raw ? json_decode($raw, true) : [];
        if (!is_array($decoded)) {
            $decoded = [];
        }
        $ids = array_values(array_unique(array_merge(array_map('intval', $decoded), [$linkId])));

        return json_encode($ids);
    }

    public function recordClickIfNeeded(ShortLink $link, Request $request): ?string
    {
        $raw = $request->cookie(self::CLICK_COOKIE);
        $clicks = $raw ? json_decode($raw, true) : [];
        if (!is_array($clicks)) {
            $clicks = [];
        }

        $nowTs = now()->timestamp;
        $key = (string) $link->id;
        $lastTs = isset($clicks[$key]) ? (int) $clicks[$key] : 0;

        if ($nowTs - $lastTs < 1800) {
            return null;
        }

        $link->increment('clicks_count');
        $clicks[$key] = $nowTs;

        return json_encode($clicks);
    }

    public function validateAndSubmit(
        ShortLink $link,
        Poll $poll,
        array $submittedAnswers,
        Request $request,
        int $issuedAt
    ): PollResponse {
        $poll->loadMissing('questions.options');
        $questionsById = $poll->questions->keyBy('id');

        // Reject any non-existent question IDs in payload (422, not 500)
        foreach (array_keys($submittedAnswers) as $qKey) {
            if (!is_numeric($qKey) || !$questionsById->has((int) $qKey)) {
                throw ValidationException::withMessages([
                    'answers' => ['Передан несуществующий вопрос.'],
                ]);
            }
        }

        $errors = [];
        $validatedAnswers = [];
        $visibleQuestions = [];
        $selectedSingleOptions = [];

        foreach ($poll->questions as $question) {
            // Variant 1: evaluate conditional visibility
            $isVisible = true;
            if ($question->condition_question_id !== null) {
                $parentVisible = $visibleQuestions[$question->condition_question_id] ?? false;
                $parentChosen = $selectedSingleOptions[$question->condition_question_id] ?? null;
                $isVisible = $parentVisible && ($parentChosen === (int) $question->condition_option_id);
            }
            $visibleQuestions[$question->id] = $isVisible;

            // Hidden question is not required and its answer is ignored & not saved
            if (!$isVisible) {
                continue;
            }

            $rawValue = $submittedAnswers[$question->id] ?? null;
            $validOptionIds = $question->options->pluck('id')->all();

            if ($question->type === Question::TYPE_SINGLE) {
                if ($rawValue === null || $rawValue === '') {
                    if ($question->is_required) {
                        $errors["answers.{$question->id}"] = ['Выберите один вариант ответа.'];
                    }
                    continue;
                }

                if (!is_numeric($rawValue) || !in_array((int) $rawValue, $validOptionIds, true)) {
                    $errors["answers.{$question->id}"] = ['Выбран некорректный вариант ответа.'];
                    continue;
                }

                $optionId = (int) $rawValue;
                $selectedSingleOptions[$question->id] = $optionId;
                $validatedAnswers[$question->id] = ['type' => 'single', 'option_ids' => [$optionId]];
            } elseif ($question->type === Question::TYPE_MULTIPLE) {
                if ($rawValue === null || $rawValue === []) {
                    if ($question->is_required) {
                        $errors["answers.{$question->id}"] = ["Выберите от {$question->min_choices} до {$question->max_choices} вариантов."];
                    }
                    continue;
                }

                if (!is_array($rawValue)) {
                    $errors["answers.{$question->id}"] = ['Некорректный формат ответа.'];
                    continue;
                }

                $optionIds = array_map('intval', $rawValue);
                if (count($optionIds) !== count(array_unique($optionIds))) {
                    $errors["answers.{$question->id}"] = ['Варианты ответа не должны повторяться.'];
                    continue;
                }

                foreach ($optionIds as $optId) {
                    if (!in_array($optId, $validOptionIds, true)) {
                        $errors["answers.{$question->id}"] = ['Выбран вариант ответа из другого вопроса или опроса.'];
                        continue 2;
                    }
                }

                $count = count($optionIds);
                if ($count < $question->min_choices || $count > $question->max_choices) {
                    $errors["answers.{$question->id}"] = ["Выберите от {$question->min_choices} до {$question->max_choices} вариантов."];
                    continue;
                }

                $validatedAnswers[$question->id] = ['type' => 'multiple', 'option_ids' => $optionIds];
            } elseif ($question->type === Question::TYPE_SCALE) {
                if ($rawValue === null || $rawValue === '') {
                    if ($question->is_required) {
                        $errors["answers.{$question->id}"] = ["Укажите оценку от 1 до {$question->scale_max}."];
                    }
                    continue;
                }

                if (filter_var($rawValue, FILTER_VALIDATE_INT) === false) {
                    $errors["answers.{$question->id}"] = ['Оценка должна быть целым числом.'];
                    continue;
                }

                $val = (int) $rawValue;
                if ($val < 1 || $val > $question->scale_max) {
                    $errors["answers.{$question->id}"] = ["Оценка должна быть от 1 до {$question->scale_max}."];
                    continue;
                }

                $validatedAnswers[$question->id] = ['type' => 'scale', 'scale_value' => $val];
            } elseif ($question->type === Question::TYPE_TEXT) {
                $trimmed = is_string($rawValue) ? trim($rawValue) : '';
                if ($trimmed === '') {
                    if ($question->is_required) {
                        $errors["answers.{$question->id}"] = ['Поле обязательно для заполнения.'];
                    }
                    continue;
                }

                if (mb_strlen($trimmed) > 500) {
                    $errors["answers.{$question->id}"] = ['Текст ответа не должен превышать 500 символов.'];
                    continue;
                }

                $validatedAnswers[$question->id] = ['type' => 'text', 'text_value' => $trimmed];
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($link, $poll, $questionsById, $validatedAnswers, $request, $issuedAt) {
            $lockedLink = ShortLink::where('id', $link->id)->lockForUpdate()->first();

            if (!$lockedLink || !$lockedLink->is_active || $lockedLink->isExpired()) {
                throw new HttpException(403, 'Ссылка недействительна');
            }

            if ($lockedLink->max_responses !== null && $lockedLink->responses_count >= $lockedLink->max_responses) {
                throw new HttpException(403, 'Лимит прохождений по ссылке исчерпан');
            }

            $duration = max(0, now()->timestamp - $issuedAt);
            $threshold = (int) config('app.suspicious_seconds_per_question', 2) * $poll->questions->count();

            $response = PollResponse::create([
                'poll_id' => $poll->id,
                'short_link_id' => $lockedLink->id,
                'ip_address' => $request->ip() ?? '0.0.0.0',
                'user_agent' => mb_substr((string) ($request->userAgent() ?? 'Unknown'), 0, 512),
                'submitted_at' => now(),
                'duration_seconds' => $duration,
                'is_suspicious' => $duration < $threshold,
                'is_excluded' => false,
            ]);

            foreach ($validatedAnswers as $questionId => $payload) {
                /** @var Question $question */
                $question = $questionsById->get($questionId);

                $answer = ResponseAnswer::create([
                    'poll_response_id' => $response->id,
                    'question_id' => $question->id,
                    'question_text_snapshot' => $question->text,
                    'scale_value' => $payload['scale_value'] ?? null,
                    'text_value' => $payload['text_value'] ?? null,
                ]);

                if (!empty($payload['option_ids'])) {
                    $optionsById = $question->options->keyBy('id');
                    foreach ($payload['option_ids'] as $optId) {
                        $opt = $optionsById->get($optId);
                        ResponseAnswerOption::create([
                            'response_answer_id' => $answer->id,
                            'question_option_id' => $opt->id,
                            'option_text_snapshot' => $opt->text,
                        ]);
                    }
                }
            }

            $lockedLink->increment('responses_count');

            return $response;
        });
    }
}
