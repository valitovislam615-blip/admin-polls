<?php

namespace App\Http\Requests\Admin;

use App\Models\Question;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.type' => ['required', Rule::in([Question::TYPE_SINGLE, Question::TYPE_MULTIPLE, Question::TYPE_SCALE, Question::TYPE_TEXT])],
            'questions.*.text' => ['required', 'string', 'min:3', 'max:255'],
            'questions.*.is_required' => ['nullable', 'boolean'],
            'questions.*.sort_order' => ['nullable', 'integer', 'min:1'],
            'questions.*.min_choices' => ['nullable', 'integer', 'min:1', 'max:6'],
            'questions.*.max_choices' => ['nullable', 'integer', 'min:1', 'max:6'],
            'questions.*.scale_max' => ['nullable', Rule::in([5, 10, '5', '10'])],
            'questions.*.condition_question_index' => ['nullable', 'integer', 'min:0'],
            'questions.*.condition_option_index' => ['nullable', 'integer', 'min:0'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*.id' => ['nullable', 'integer'],
            'questions.*.options.*.text' => ['nullable', 'string', 'max:128'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $startsAt = $this->input('starts_at');
                $endsAt = $this->input('ends_at');

                if ($startsAt && $endsAt) {
                    $tz = config('app.display_timezone', 'Asia/Almaty');
                    try {
                        $s = Carbon::parse($startsAt, $tz);
                        $e = Carbon::parse($endsAt, $tz);
                        if (!$e->gt($s)) {
                            $validator->errors()->add('ends_at', 'Дата окончания должна быть строго позже даты начала.');
                        }
                    } catch (\Throwable) {
                        // Date rule handles invalid date format
                    }
                }

                $questions = $this->input('questions', []);
                if (!is_array($questions)) {
                    return;
                }

                foreach (array_values($questions) as $qIdx => $q) {
                    $type = $q['type'] ?? null;

                    if (in_array($type, [Question::TYPE_SINGLE, Question::TYPE_MULTIPLE], true)) {
                        $options = $q['options'] ?? [];
                        $optCount = is_array($options) ? count($options) : 0;

                        if ($optCount < 2 || $optCount > 6) {
                            $validator->errors()->add("questions.{$qIdx}.options", 'Должно быть от 2 до 6 вариантов ответа.');
                        } else {
                            $seen = [];
                            foreach ($options as $optIdx => $opt) {
                                $optText = trim((string) (is_array($opt) ? ($opt['text'] ?? '') : $opt));
                                if ($optText === '') {
                                    $validator->errors()->add("questions.{$qIdx}.options.{$optIdx}.text", 'Текст варианта ответа обязателен.');
                                    continue;
                                }
                                if (mb_strlen($optText) > 128) {
                                    $validator->errors()->add("questions.{$qIdx}.options.{$optIdx}.text", 'Максимум 128 символов.');
                                    continue;
                                }
                                $norm = mb_strtolower($optText);
                                if (isset($seen[$norm])) {
                                    $validator->errors()->add("questions.{$qIdx}.options.{$optIdx}.text", 'Варианты ответа в пределах вопроса должны быть уникальны.');
                                }
                                $seen[$norm] = true;
                            }
                        }

                        if ($type === Question::TYPE_MULTIPLE) {
                            $min = (int) ($q['min_choices'] ?? 0);
                            $max = (int) ($q['max_choices'] ?? 0);
                            if ($min < 1 || $max < $min || $max > $optCount) {
                                $validator->errors()->add(
                                    "questions.{$qIdx}.min_choices",
                                    "Должно выполняться 1 ≤ min ≤ max ≤ {$optCount}."
                                );
                            }
                        }
                    } elseif ($type === Question::TYPE_SCALE) {
                        $scaleMax = (int) ($q['scale_max'] ?? 0);
                        if (!in_array($scaleMax, [5, 10], true)) {
                            $validator->errors()->add("questions.{$qIdx}.scale_max", 'Значение шкалы должно быть 5 или 10.');
                        }
                    }
                }
            },
        ];
    }
}
