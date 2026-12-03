@extends('layouts.public')
@section('title', $poll->title)
@section('content')
<div class="meta">{{ $poll->category?->title }}</div>
<h1>{{ $poll->title }}</h1>
<p class="desc">{{ $poll->description }}</p>

@if($errors->any())
    <div style="background:#fee2e2; color:#991b1b; padding:12px; border-radius:6px; margin-bottom:16px; font-size:14px;">
        Пожалуйста, исправьте ошибки в форме.
    </div>
@endif

<form method="POST" action="{{ route('public.poll.submit', $code) }}" id="publicPollForm">
    @csrf
    <input type="hidden" name="_form_token" value="{{ $formToken }}">

    @foreach($poll->questions as $question)
        @php
            $condQ = $question->condition_question_id;
            $condOpt = $question->condition_option_id;
            $oldVal = old("answers.{$question->id}");
        @endphp
        <div class="question-block"
             data-question-id="{{ $question->id }}"
             data-type="{{ $question->type }}"
             data-required="{{ $question->is_required ? '1' : '0' }}"
             data-min-choices="{{ $question->min_choices ?? 1 }}"
             data-max-choices="{{ $question->max_choices ?? 6 }}"
             @if($condQ) data-cond-question="{{ $condQ }}" data-cond-option="{{ $condOpt }}" @endif>

            <div class="question-title">
                {{ $question->sort_order }}. {{ $question->text }}
                @if($question->is_required)
                    <span class="required-mark">*</span>
                @endif
            </div>

            @if($question->type === 'single')
                @foreach($question->options as $opt)
                    <label class="option-label">
                        <input type="radio"
                               name="answers[{{ $question->id }}]"
                               value="{{ $opt->id }}"
                               @checked((string)$oldVal === (string)$opt->id)>
                        <span>{{ $opt->text }}</span>
                    </label>
                @endforeach
            @elseif($question->type === 'multiple')
                <div style="font-size:12px; color:#64748b; margin-bottom:6px;">
                    Выберите от {{ $question->min_choices }} до {{ $question->max_choices }} вариантов
                </div>
                @php $oldArr = is_array($oldVal) ? array_map('strval', $oldVal) : []; @endphp
                @foreach($question->options as $opt)
                    <label class="option-label">
                        <input type="checkbox"
                               name="answers[{{ $question->id }}][]"
                               value="{{ $opt->id }}"
                               @checked(in_array((string)$opt->id, $oldArr, true))>
                        <span>{{ $opt->text }}</span>
                    </label>
                @endforeach
            @elseif($question->type === 'scale')
                <div class="scale-row">
                    @for($i = 1; $i <= $question->scale_max; $i++)
                        <label class="scale-item">
                            <input type="radio"
                                   name="answers[{{ $question->id }}]"
                                   value="{{ $i }}"
                                   @checked((string)$oldVal === (string)$i)>
                            <span>{{ $i }}</span>
                        </label>
                    @endfor
                </div>
            @elseif($question->type === 'text')
                <textarea name="answers[{{ $question->id }}]" rows="3" maxlength="500" placeholder="Ваш ответ (до 500 символов)">{{ is_string($oldVal) ? $oldVal : '' }}</textarea>
            @endif

            @error("answers.{$question->id}")
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>
    @endforeach

    <button type="submit" class="btn-submit" id="submitBtn">Завершить опрос</button>
</form>

<script>
(function() {
    const form = document.getElementById('publicPollForm');
    const submitBtn = document.getElementById('submitBtn');
    const blocks = Array.from(form.querySelectorAll('.question-block'));

    function getSelectedSingle(qId) {
        const checked = form.querySelector(`input[name="answers[${qId}]"]:checked`);
        return checked ? checked.value : null;
    }

    function updateVisibilityAndState() {
        const visibleMap = {};

        blocks.forEach(block => {
            const qId = block.dataset.questionId;
            const condQ = block.dataset.condQuestion;
            const condOpt = block.dataset.condOption;

            let isVisible = true;
            if (condQ) {
                const parentVisible = visibleMap[condQ] !== false;
                const parentVal = getSelectedSingle(condQ);
                isVisible = parentVisible && parentVal === condOpt;
            }
            visibleMap[qId] = isVisible;

            block.classList.toggle('hidden-question', !isVisible);
            block.querySelectorAll('input, textarea, select').forEach(el => {
                el.disabled = !isVisible;
            });
        });

        let allRequiredAnswered = true;
        blocks.forEach(block => {
            const qId = block.dataset.questionId;
            if (!visibleMap[qId] || block.dataset.required !== '1') {
                return;
            }
            const type = block.dataset.type;
            if (type === 'single' || type === 'scale') {
                if (!form.querySelector(`input[name="answers[${qId}]"]:checked`)) {
                    allRequiredAnswered = false;
                }
            } else if (type === 'multiple') {
                const checkedCount = form.querySelectorAll(`input[name="answers[${qId}][]"]:checked`).length;
                const min = parseInt(block.dataset.minChoices || '1', 10);
                const max = parseInt(block.dataset.maxChoices || '6', 10);
                if (checkedCount < min || checkedCount > max) {
                    allRequiredAnswered = false;
                }
            } else if (type === 'text') {
                const ta = form.querySelector(`textarea[name="answers[${qId}]"]`);
                if (!ta || ta.value.trim() === '') {
                    allRequiredAnswered = false;
                }
            }
        });

        submitBtn.disabled = !allRequiredAnswered;
    }

    form.addEventListener('change', updateVisibilityAndState);
    form.addEventListener('input', updateVisibilityAndState);
    updateVisibilityAndState();
})();
</script>
@endsection
