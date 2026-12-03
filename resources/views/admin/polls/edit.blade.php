@extends('layouts.admin')
@section('title', 'Редактировать опрос')
@section('content')
<div class="card">
    <div class="flex" style="justify-content: space-between; margin-bottom: 12px;">
        <h1 style="margin:0;">Редактировать опрос</h1>
        <span class="badge badge-{{ $poll->status }}">{{ $poll->statusLabel() }}</span>
    </div>

    @if(!$poll->isDraft())
        <div class="alert alert-info">
            @if($hasResponses)
                У опроса уже есть ответы: разрешено менять только заголовок, описание, период и тексты вопросов/вариантов.
            @else
                Опрос опубликован/закрыт (ответов нет): нельзя добавлять/удалять вопросы и варианты, менять типы, параметры и обязательность.
            @endif
        </div>
    @endif

    @php
        $tz = config('app.display_timezone', 'Asia/Almaty');
        $startsVal = old('starts_at', $poll->starts_at ? $poll->starts_at->copy()->setTimezone($tz)->format('Y-m-d\TH:i') : '');
        $endsVal = old('ends_at', $poll->ends_at ? $poll->ends_at->copy()->setTimezone($tz)->format('Y-m-d\TH:i') : '');
        $qIndexById = $poll->questions->values()->pluck('id')->flip();
        $mappedQuestions = $poll->questions->values()->map(function ($q) use ($poll, $qIndexById) {
            $condQIdx = $q->condition_question_id ? ($qIndexById[$q->condition_question_id] ?? '') : '';
            $condOptIdx = '';
            if ($condQIdx !== '' && $q->condition_option_id) {
                $parentQ = $poll->questions->values()->get($condQIdx);
                if ($parentQ) {
                    $optIdx = $parentQ->options->values()->pluck('id')->search($q->condition_option_id);
                    $condOptIdx = $optIdx !== false ? $optIdx : '';
                }
            }
            return [
                'id' => $q->id,
                'type' => $q->type,
                'text' => $q->text,
                'is_required' => $q->is_required ? 1 : 0,
                'sort_order' => $q->sort_order,
                'min_choices' => $q->min_choices,
                'max_choices' => $q->max_choices,
                'scale_max' => $q->scale_max,
                'condition_question_index' => $condQIdx,
                'condition_option_index' => $condOptIdx,
                'options' => $q->options->map(fn($o) => ['id' => $o->id, 'text' => $o->text])->values()->all(),
            ];
        })->all();
        $formQuestions = old('questions', $mappedQuestions);
    @endphp

    <form method="POST" action="{{ route('admin.polls.update', $poll) }}">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label>Заголовок</label>
            <input type="text" name="title" value="{{ old('title', $poll->title) }}" required>
            @error('title') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label>Описание</label>
            <textarea name="description" rows="3" required>{{ old('description', $poll->description) }}</textarea>
            @error('description') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="filters">
            <div class="form-group">
                <label>Категория</label>
                @if($hasResponses)
                    <input type="hidden" name="category_id" value="{{ $poll->category_id }}">
                    <input type="text" value="{{ $poll->category?->title }}" disabled>
                @else
                    <select name="category_id" required>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id', $poll->category_id) == $cat->id)>{{ $cat->title }}</option>
                        @endforeach
                    </select>
                @endif
                @error('category_id') <div class="error-text">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label>Начало (Asia/Almaty)</label>
                <input type="datetime-local" name="starts_at" value="{{ $startsVal }}">
                @error('starts_at') <div class="error-text">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label>Окончание (Asia/Almaty)</label>
                <input type="datetime-local" name="ends_at" value="{{ $endsVal }}">
                @error('ends_at') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <h2>Вопросы</h2>
        <div id="editQuestionsContainer"></div>

        <div class="flex" style="margin-top: 16px;">
            @if($poll->isDraft())
                <button type="button" class="btn" onclick="addEditQuestion()">+ Добавить вопрос</button>
            @endif
            <button type="submit" class="btn btn-primary">Сохранить изменения</button>
            <a href="{{ route('admin.polls.index') }}" class="btn">Назад к списку</a>
        </div>
    </form>
</div>

<script>
const isDraft = @json($poll->isDraft());
const hasResponses = @json($hasResponses);
let editQuestions = @json(array_values($formQuestions));
const editErrors = @json($errors->getMessages());

function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function renderEdit() {
    const el = document.getElementById('editQuestionsContainer');
    el.innerHTML = '';
    editQuestions.forEach((q, qIdx) => {
        const type = q.type;
        const isChoice = type === 'single' || type === 'multiple';
        const opts = q.options || [];
        let optsHtml = '';

        if (isChoice) {
            opts.forEach((o, oIdx) => {
                optsHtml += `
                <div class="flex" style="margin-bottom:6px;">
                    ${o.id ? `<input type="hidden" name="questions[${qIdx}][options][${oIdx}][id]" value="${o.id}">` : ''}
                    <input type="text" name="questions[${qIdx}][options][${oIdx}][text]" value="${esc(o.text)}" oninput="editQuestions[${qIdx}].options[${oIdx}].text=this.value" style="flex:1;" required>
                    ${isDraft && opts.length > 2 ? `<button type="button" class="btn btn-danger btn-sm" onclick="editQuestions[${qIdx}].options.splice(${oIdx},1);renderEdit()">×</button>` : ''}
                </div>`;
            });
            if (isDraft && opts.length < 6) {
                optsHtml += `<button type="button" class="btn btn-sm" onclick="editQuestions[${qIdx}].options.push({text:''});renderEdit()">+ Вариант</button>`;
            }
        }

        const block = document.createElement('div');
        block.className = 'card';
        block.style.background = '#f8fafc';
        block.innerHTML = `
            <div class="flex" style="justify-content: space-between; margin-bottom:8px;">
                <strong>Вопрос #${qIdx + 1} (${esc(type)})</strong>
                ${isDraft && editQuestions.length > 1 ? `<button type="button" class="btn btn-danger btn-sm" onclick="editQuestions.splice(${qIdx},1);renderEdit()">Удалить</button>` : ''}
            </div>
            ${q.id ? `<input type="hidden" name="questions[${qIdx}][id]" value="${q.id}">` : ''}
            ${!isDraft ? `<input type="hidden" name="questions[${qIdx}][type]" value="${esc(type)}">` : ''}
            ${!isDraft ? `<input type="hidden" name="questions[${qIdx}][is_required]" value="${q.is_required ? 1 : 0}">` : ''}
            ${!isDraft && type==='multiple' ? `<input type="hidden" name="questions[${qIdx}][min_choices]" value="${q.min_choices}"><input type="hidden" name="questions[${qIdx}][max_choices]" value="${q.max_choices}">` : ''}
            ${!isDraft && type==='scale' ? `<input type="hidden" name="questions[${qIdx}][scale_max]" value="${q.scale_max}">` : ''}

            <div class="filters">
                <div class="form-group" style="grid-column: span 2;">
                    <label>Текст вопроса</label>
                    <input type="text" name="questions[${qIdx}][text]" value="${esc(q.text)}" oninput="editQuestions[${qIdx}].text=this.value" required>
                </div>
                <div class="form-group">
                    <label>Порядок</label>
                    <input type="number" name="questions[${qIdx}][sort_order]" value="${q.sort_order ?? (qIdx+1)}" ${hasResponses ? 'readonly' : ''}>
                </div>
            </div>
            ${isDraft ? `
                <div class="filters">
                    <div class="form-group">
                        <label>Тип</label>
                        <select name="questions[${qIdx}][type]" onchange="editQuestions[${qIdx}].type=this.value;renderEdit()">
                            <option value="single" ${type==='single'?'selected':''}>single</option>
                            <option value="multiple" ${type==='multiple'?'selected':''}>multiple</option>
                            <option value="scale" ${type==='scale'?'selected':''}>scale</option>
                            <option value="text" ${type==='text'?'selected':''}>text</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><input type="hidden" name="questions[${qIdx}][is_required]" value="0"><input type="checkbox" name="questions[${qIdx}][is_required]" value="1" ${q.is_required ? 'checked' : ''} onchange="editQuestions[${qIdx}].is_required=this.checked?1:0"> Обязательный</label>
                    </div>
                </div>` : ''}
            ${isChoice ? `<div class="form-group"><label>Варианты</label>${optsHtml}</div>` : ''}
        `;
        el.appendChild(block);
    });
}

function addEditQuestion() {
    editQuestions.push({type:'single', text:'', is_required:1, sort_order:editQuestions.length+1, options:[{text:''},{text:''}]});
    renderEdit();
}

renderEdit();
</script>
@endsection
