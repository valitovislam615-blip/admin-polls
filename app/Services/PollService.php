<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Question;
use App\Models\QuestionOption;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PollService
{
    public function createPoll(array $data): Poll
    {
        return DB::transaction(function () use ($data) {
            $poll = Poll::create([
                'category_id' => $data['category_id'],
                'title' => trim($data['title']),
                'description' => trim($data['description']),
                'status' => Poll::STATUS_DRAFT,
                'starts_at' => $this->parseAlmatyToUtc($data['starts_at'] ?? null),
                'ends_at' => $this->parseAlmatyToUtc($data['ends_at'] ?? null),
            ]);

            $this->syncQuestionsInDraft($poll, $data['questions'] ?? []);

            return $poll->load('questions.options');
        });
    }

    public function updatePoll(Poll $poll, array $data): Poll
    {
        return DB::transaction(function () use ($poll, $data) {
            $hasResponses = $poll->responses()->exists();

            if ($poll->isDraft()) {
                $poll->update([
                    'category_id' => $data['category_id'],
                    'title' => trim($data['title']),
                    'description' => trim($data['description']),
                    'starts_at' => $this->parseAlmatyToUtc($data['starts_at'] ?? null),
                    'ends_at' => $this->parseAlmatyToUtc($data['ends_at'] ?? null),
                ]);

                $this->syncQuestionsInDraft($poll, $data['questions'] ?? []);
                return $poll->load('questions.options');
            }

            if ($hasResponses) {
                if ((int) ($data['category_id'] ?? $poll->category_id) !== (int) $poll->category_id) {
                    throw ValidationException::withMessages([
                        'category_id' => ['Нельзя менять категорию после получения ответов.'],
                    ]);
                }

                $poll->update([
                    'title' => trim($data['title']),
                    'description' => trim($data['description']),
                    'starts_at' => $this->parseAlmatyToUtc($data['starts_at'] ?? null),
                    'ends_at' => $this->parseAlmatyToUtc($data['ends_at'] ?? null),
                ]);

                $this->updateTextsOnly($poll, $data['questions'] ?? [], allowSortOrderChange: false);
                return $poll->load('questions.options');
            }

            // Published or closed, 0 responses
            $poll->update([
                'category_id' => $data['category_id'],
                'title' => trim($data['title']),
                'description' => trim($data['description']),
                'starts_at' => $this->parseAlmatyToUtc($data['starts_at'] ?? null),
                'ends_at' => $this->parseAlmatyToUtc($data['ends_at'] ?? null),
            ]);

            $this->updateTextsOnly($poll, $data['questions'] ?? [], allowSortOrderChange: true);
            return $poll->load('questions.options');
        });
    }

    public function changeStatus(Poll $poll, string $newStatus): Poll
    {
        if ($newStatus === Poll::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => ['Нельзя вернуть опрос в статус черновика.'],
            ]);
        }

        if ($newStatus === Poll::STATUS_PUBLISHED) {
            if ($poll->isClosed() && !$poll->canBeRepublished()) {
                throw ValidationException::withMessages([
                    'status' => ['Нельзя повторно опубликовать закрытый опрос с истёкшим периодом проведения.'],
                ]);
            }

            $poll->loadMissing('questions.options');
            if ($poll->questions->isEmpty()) {
                throw ValidationException::withMessages([
                    'status' => ['Нельзя опубликовать опрос без вопросов.'],
                ]);
            }

            foreach ($poll->questions as $question) {
                $this->assertQuestionValidForPublish($question);
            }
        }

        if ($newStatus === Poll::STATUS_CLOSED && $poll->isDraft()) {
            throw ValidationException::withMessages([
                'status' => ['Нельзя закрыть неопубликованный черновик.'],
            ]);
        }

        $poll->update(['status' => $newStatus]);

        return $poll;
    }

    public function copyPoll(Poll $source): Poll
    {
        return DB::transaction(function () use ($source) {
            $source->load('questions.options');

            $newTitle = $this->generateCopyTitle($source->title);

            $copy = Poll::create([
                'category_id' => $source->category_id,
                'title' => $newTitle,
                'description' => $source->description,
                'status' => Poll::STATUS_DRAFT,
                'starts_at' => $source->starts_at,
                'ends_at' => $source->ends_at,
            ]);

            $questionMap = [];
            $optionMap = [];

            foreach ($source->questions as $oldQ) {
                $newQ = Question::create([
                    'poll_id' => $copy->id,
                    'type' => $oldQ->type,
                    'text' => $oldQ->text,
                    'is_required' => $oldQ->is_required,
                    'sort_order' => $oldQ->sort_order,
                    'min_choices' => $oldQ->min_choices,
                    'max_choices' => $oldQ->max_choices,
                    'scale_max' => $oldQ->scale_max,
                ]);
                $questionMap[$oldQ->id] = $newQ;

                foreach ($oldQ->options as $oldOpt) {
                    $newOpt = QuestionOption::create([
                        'question_id' => $newQ->id,
                        'text' => $oldOpt->text,
                        'normalized_text' => mb_strtolower(trim($oldOpt->text)),
                        'sort_order' => $oldOpt->sort_order,
                    ]);
                    $optionMap[$oldOpt->id] = $newOpt->id;
                }
            }

            // Remap conditional question references
            foreach ($source->questions as $oldQ) {
                if ($oldQ->condition_question_id && isset($questionMap[$oldQ->condition_question_id])) {
                    $newQ = $questionMap[$oldQ->id];
                    $newCondQ = $questionMap[$oldQ->condition_question_id];
                    $newCondOptId = $optionMap[$oldQ->condition_option_id] ?? null;
                    if ($newCondOptId) {
                        $newQ->update([
                            'condition_question_id' => $newCondQ->id,
                            'condition_option_id' => $newCondOptId,
                        ]);
                    }
                }
            }

            return $copy->load('questions.options');
        });
    }

    private function syncQuestionsInDraft(Poll $poll, array $questionsData): void
    {
        // Clear conditions first to avoid FK constraint issues when deleting
        $poll->questions()->update([
            'condition_question_id' => null,
            'condition_option_id' => null,
        ]);
        $poll->questions()->delete();

        $createdQuestions = [];
        $createdOptionsByQIndex = [];

        foreach (array_values($questionsData) as $index => $qData) {
            $type = $qData['type'];
            $question = Question::create([
                'poll_id' => $poll->id,
                'type' => $type,
                'text' => trim($qData['text']),
                'is_required' => (bool) ($qData['is_required'] ?? true),
                'sort_order' => (int) ($qData['sort_order'] ?? ($index + 1)),
                'min_choices' => $type === Question::TYPE_MULTIPLE ? (int) ($qData['min_choices'] ?? 1) : null,
                'max_choices' => $type === Question::TYPE_MULTIPLE ? (int) ($qData['max_choices'] ?? 1) : null,
                'scale_max' => $type === Question::TYPE_SCALE ? (int) ($qData['scale_max'] ?? 5) : null,
            ]);

            $createdQuestions[$index] = $question;
            $createdOptionsByQIndex[$index] = [];

            if (in_array($type, [Question::TYPE_SINGLE, Question::TYPE_MULTIPLE], true)) {
                foreach (array_values($qData['options'] ?? []) as $optIdx => $optData) {
                    $optText = is_array($optData) ? ($optData['text'] ?? '') : (string) $optData;
                    $option = QuestionOption::create([
                        'question_id' => $question->id,
                        'text' => trim($optText),
                        'normalized_text' => mb_strtolower(trim($optText)),
                        'sort_order' => $optIdx + 1,
                    ]);
                    $createdOptionsByQIndex[$index][$optIdx] = $option;
                }
            }
        }

        // Second pass: apply Variant 1 conditional show rules
        foreach (array_values($questionsData) as $index => $qData) {
            $condQIdx = $qData['condition_question_index'] ?? null;
            $condOptIdx = $qData['condition_option_index'] ?? null;

            if ($condQIdx === null || $condQIdx === '') {
                continue;
            }

            $condQIdx = (int) $condQIdx;
            $condOptIdx = (int) $condOptIdx;

            if (!isset($createdQuestions[$condQIdx])) {
                throw ValidationException::withMessages([
                    "questions.{$index}.condition_question_index" => ['Указанный родительский вопрос не найден.'],
                ]);
            }

            $parentQ = $createdQuestions[$condQIdx];
            $currentQ = $createdQuestions[$index];

            if ($parentQ->sort_order >= $currentQ->sort_order) {
                throw ValidationException::withMessages([
                    "questions.{$index}.condition_question_index" => ['Условие может ссылаться только на предыдущий вопрос.'],
                ]);
            }

            if ($parentQ->type !== Question::TYPE_SINGLE) {
                throw ValidationException::withMessages([
                    "questions.{$index}.condition_question_index" => ['Условие может ссылаться только на вопрос типа «Один вариант».'],
                ]);
            }

            if (!isset($createdOptionsByQIndex[$condQIdx][$condOptIdx])) {
                throw ValidationException::withMessages([
                    "questions.{$index}.condition_option_index" => ['Указанный вариант ответа для условия не найден.'],
                ]);
            }

            $currentQ->update([
                'condition_question_id' => $parentQ->id,
                'condition_option_id' => $createdOptionsByQIndex[$condQIdx][$condOptIdx]->id,
            ]);
        }
    }

    private function updateTextsOnly(Poll $poll, array $questionsData, bool $allowSortOrderChange): void
    {
        $existingQuestions = $poll->questions()->with('options')->get()->keyBy('id');

        if (count($questionsData) !== $existingQuestions->count()) {
            throw ValidationException::withMessages([
                'questions' => ['В этом статусе нельзя добавлять или удалять вопросы.'],
            ]);
        }

        foreach ($questionsData as $idx => $qData) {
            $qId = (int) ($qData['id'] ?? 0);
            if (!$existingQuestions->has($qId)) {
                throw ValidationException::withMessages([
                    "questions.{$idx}" => ['Нельзя добавлять или заменять вопросы в этом статусе.'],
                ]);
            }

            $question = $existingQuestions->get($qId);

            if (($qData['type'] ?? $question->type) !== $question->type) {
                throw ValidationException::withMessages([
                    "questions.{$idx}.type" => ['Нельзя менять тип вопроса после публикации.'],
                ]);
            }

            if ((bool) ($qData['is_required'] ?? $question->is_required) !== $question->is_required) {
                throw ValidationException::withMessages([
                    "questions.{$idx}.is_required" => ['Нельзя менять обязательность вопроса после публикации.'],
                ]);
            }

            if ($question->type === Question::TYPE_MULTIPLE) {
                if ((int) ($qData['min_choices'] ?? $question->min_choices) !== (int) $question->min_choices
                    || (int) ($qData['max_choices'] ?? $question->max_choices) !== (int) $question->max_choices) {
                    throw ValidationException::withMessages([
                        "questions.{$idx}.min_choices" => ['Нельзя менять параметры выбора после публикации.'],
                    ]);
                }
            }

            if ($question->type === Question::TYPE_SCALE) {
                if ((int) ($qData['scale_max'] ?? $question->scale_max) !== (int) $question->scale_max) {
                    throw ValidationException::withMessages([
                        "questions.{$idx}.scale_max" => ['Нельзя менять шкалу после публикации.'],
                    ]);
                }
            }

            $updatePayload = ['text' => trim($qData['text'])];
            if ($allowSortOrderChange && isset($qData['sort_order'])) {
                $updatePayload['sort_order'] = (int) $qData['sort_order'];
            }
            $question->update($updatePayload);

            if ($question->hasOptions()) {
                $existingOptions = $question->options->keyBy('id');
                $submittedOptions = $qData['options'] ?? [];
                if (count($submittedOptions) !== $existingOptions->count()) {
                    throw ValidationException::withMessages([
                        "questions.{$idx}.options" => ['Нельзя добавлять или удалять варианты ответа после публикации.'],
                    ]);
                }

                foreach ($submittedOptions as $optIdx => $optData) {
                    $optId = (int) ($optData['id'] ?? 0);
                    if (!$existingOptions->has($optId)) {
                        throw ValidationException::withMessages([
                            "questions.{$idx}.options.{$optIdx}" => ['Нельзя добавлять или заменять варианты ответа после публикации.'],
                        ]);
                    }
                    $optText = trim($optData['text'] ?? '');
                    $existingOptions->get($optId)->update([
                        'text' => $optText,
                        'normalized_text' => mb_strtolower($optText),
                    ]);
                }
            }
        }
    }

    private function assertQuestionValidForPublish(Question $question): void
    {
        if (in_array($question->type, [Question::TYPE_SINGLE, Question::TYPE_MULTIPLE], true)) {
            $optCount = $question->options->count();
            if ($optCount < 2 || $optCount > 6) {
                throw ValidationException::withMessages([
                    'status' => ["Вопрос «{$question->text}» должен иметь от 2 до 6 вариантов ответа."],
                ]);
            }
            if ($question->type === Question::TYPE_MULTIPLE) {
                if ($question->min_choices < 1 || $question->max_choices < $question->min_choices || $question->max_choices > $optCount) {
                    throw ValidationException::withMessages([
                        'status' => ["Некорректные границы min/max в вопросе «{$question->text}»."],
                    ]);
                }
            }
        } elseif ($question->type === Question::TYPE_SCALE) {
            if (!in_array($question->scale_max, [5, 10], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Шкала в вопросе «{$question->text}» должна быть 5 или 10."],
                ]);
            }
        }
    }

    private function generateCopyTitle(string $baseTitle): string
    {
        $candidate = "{$baseTitle} (копия)";
        if (!Poll::withTrashed()->where('title', $candidate)->exists()) {
            return mb_substr($candidate, 0, 255);
        }

        $n = 2;
        while (true) {
            $candidate = "{$baseTitle} (копия {$n})";
            if (!Poll::withTrashed()->where('title', $candidate)->exists()) {
                return mb_substr($candidate, 0, 255);
            }
            $n++;
        }
    }

    public function parseAlmatyToUtc(?string $dateTime): ?Carbon
    {
        if (!$dateTime) {
            return null;
        }

        return Carbon::parse($dateTime, config('app.display_timezone', 'Asia/Almaty'))->utc();
    }
}
