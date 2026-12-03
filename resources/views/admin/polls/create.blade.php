@extends('layouts.admin')
@section('title', 'Создать опрос')
@section('content')
<div class="card">
    <h1>Создать опрос</h1>
    @php
        $tz = config('app.display_timezone', 'Asia/Almaty');
        $oldQuestions = old('questions', [[
            'type' => 'single',
            'text' => '',
            'is_required' => 1,
            'sort_order' => 1,
            'min_choices' => 1,
            'max_choices' => 2,
            'scale_max' => 5,
            'condition_question_index' => '',
            'condition_option_index' => '',
            'options' => [['text' => ''], ['text' => '']],
        ]]);
        $validationErrors = $errors->getMessages();
    @endphp

    <form method="POST" action="{{ route('admin.polls.store') }}" id="pollForm">
        @csrf
        <div class="form-group">
            <label for="title">Заголовок</label>
            <input type="text" id="title" name="title" value="{{ old('title') }}" required>
            @error('title') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label for="description">Описание</label>
            <textarea id="description" name="description" rows="3" required>{{ old('description') }}</textarea>
            @error('description') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="filters">
            <div class="form-group">
                <label for="category_id">Категория</label>
                <select id="category_id" name="category_id" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->title }}</option>
                    @endforeach
                </select>
                @error('category_id') <div class="error-text">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label for="starts_at">Начало (Asia/Almaty)</label>
                <input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at') }}">
                @error('starts_at') <div class="error-text">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label for="ends_at">Окончание (Asia/Almaty)</label>
                <input type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at') }}">
                @error('ends_at') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <h2>Вопросы</h2>
        @error('questions') <div class="error-text">{{ $message }}</div> @enderror
        <div id="questionsContainer"></div>

        <div class="flex" style="margin-top: 16px;">
            <button type="button" class="btn" onclick="addQuestion()">+ Добавить вопрос</button>
            <button type="submit" class="btn btn-primary">Создать опрос (черновик)</button>
        </div>
    </form>
</div>

<script>
let questions = @json(array_values($oldQuestions));
const serverErrors = @json($validationErrors);

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function errFor(key) {
    return serverErrors[key] ? `<div class="error-text">${escapeHtml(serverErrors[key][0])}</div>` : '';
}

function renderQuestions() {
    const container = document.getElementById('questionsContainer');
    container.innerHTML = '';

    questions.forEach((q, qIdx) => {
        const type = q.type || 'single';
        const isChoice = type === 'single' || type === 'multiple';
        const opts = q.options || [{text:''},{text:''}];

        let condQuestionSelect = `<option value="">Нет условия</option>`;
        for (let p = 0; p < qIdx; p++) {
            if ((questions[p].type || 'single') === 'single') {
                const sel = String(q.condition_question_index) === String(p) ? 'selected' : '';
                condQuestionSelect += `<option value="${p}" ${sel}>Вопрос #${p + 1}: ${escapeHtml((questions[p].text || '').slice(0, 40))}</option>`;
            }
        }

        let condOptionSelect = `<option value="">Выберите вариант...</option>`;
        if (q.condition_question_index !== '' && q.condition_question_index !== null && questions[q.condition_question_index]) {
            (questions[q.condition_question_index].options || []).forEach((o, oIdx) => {
                const sel = String(q.condition_option_index) === String(oIdx) ? 'selected' : '';
                condOptionSelect += `<option value="${oIdx}" ${sel}>${escapeHtml(o.text || ('Вариант ' + (oIdx + 1)))}</option>`;
            });
        }

        let optionsHtml = '';
        if (isChoice) {
            opts.forEach((o, oIdx) => {
                optionsHtml += `
                <div class="flex" style="margin-bottom:6px;">
                    <input type="text" name="questions[${qIdx}][options][${oIdx}][text]" value="${escapeHtml(o.text)}" placeholder="Вариант ${oIdx + 1}" oninput="questions[${qIdx}].options[${oIdx}].text = this.value" style="flex:1;">
                    ${opts.length > 2 ? `<button type="button" class="btn btn-danger btn-sm" onclick="removeOption(${qIdx}, ${oIdx})">×</button>` : ''}
                </div>
                ${errFor(`questions.${qIdx}.options.${oIdx}.text`)}`;
            });
            if (opts.length < 6) {
                optionsHtml += `<button type="button" class="btn btn-sm" onclick="addOption(${qIdx})">+ Вариант</button>`;
            }
            optionsHtml += errFor(`questions.${qIdx}.options`);
        }

        const block = document.createElement('div');
        block.className = 'card';
        block.style.background = '#f8fafc';
        block.innerHTML = `
            <div class="flex" style="justify-content: space-between; margin-bottom:10px;">
                <strong>Вопрос #${qIdx + 1}</strong>
                ${questions.length > 1 ? `<button type="button" class="btn btn-danger btn-sm" onclick="removeQuestion(${qIdx})">Удалить вопрос</button>` : ''}
            </div>
            <input type="hidden" name="questions[${qIdx}][sort_order]" value="${qIdx + 1}">
            <div class="filters">
                <div class="form-group">
                    <label>Тип вопроса</label>
                    <select name="questions[${qIdx}][type]" onchange="questions[${qIdx}].type = this.value; renderQuestions()">
                        <option value="single" ${type==='single'?'selected':''}>Один вариант (single)</option>
                        <option value="multiple" ${type==='multiple'?'selected':''}>Несколько вариантов (multiple)</option>
                        <option value="scale" ${type==='scale'?'selected':''}>Шкала (scale)</option>
                        <option value="text" ${type==='text'?'selected':''}>Свободный ответ (text)</option>
                    </select>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Текст вопроса</label>
                    <input type="text" name="questions[${qIdx}][text]" value="${escapeHtml(q.text)}" oninput="questions[${qIdx}].text = this.value" required>
                    ${errFor(`questions.${qIdx}.text`)}
                </div>
                <div class="form-group">
                    <label><input type="hidden" name="questions[${qIdx}][is_required]" value="0"><input type="checkbox" name="questions[${qIdx}][is_required]" value="1" ${q.is_required == 1 || q.is_required === true ? 'checked' : ''} onchange="questions[${qIdx}].is_required = this.checked ? 1 : 0"> Обязательный</label>
                </div>
            </div>
            ${type === 'multiple' ? `
                <div class="filters">
                    <div class="form-group">
                        <label>Мин. вариантов</label>
                        <input type="number" name="questions[${qIdx}][min_choices]" min="1" max="6" value="${escapeHtml(q.min_choices ?? 1)}" oninput="questions[${qIdx}].min_choices = this.value">
                        ${errFor(`questions.${qIdx}.min_choices`)}
                    </div>
                    <div class="form-group">
                        <label>Макс. вариантов</label>
                        <input type="number" name="questions[${qIdx}][max_choices]" min="1" max="6" value="${escapeHtml(q.max_choices ?? 2)}" oninput="questions[${qIdx}].max_choices = this.value">
                    </div>
                </div>` : ''}
            ${type === 'scale' ? `
                <div class="form-group" style="max-width:200px;">
                    <label>Максимум шкалы (N)</label>
                    <select name="questions[${qIdx}][scale_max]" onchange="questions[${qIdx}].scale_max = this.value">
                        <option value="5" ${String(q.scale_max) === '5' ? 'selected' : ''}>5</option>
                        <option value="10" ${String(q.scale_max) === '10' ? 'selected' : ''}>10</option>
                    </select>
                    ${errFor(`questions.${qIdx}.scale_max`)}
                </div>` : ''}
            ${isChoice ? `<div class="form-group"><label>Варианты ответа</label>${optionsHtml}</div>` : ''}
            <div class="filters" style="margin-top:8px;">
                <div class="form-group">
                    <label>Условие показа (если в предыдущем single-вопросе)</label>
                    <select name="questions[${qIdx}][condition_question_index]" onchange="questions[${qIdx}].condition_question_index = this.value; questions[${qIdx}].condition_option_index = ''; renderQuestions()">
                        ${condQuestionSelect}
                    </select>
                    ${errFor(`questions.${qIdx}.condition_question_index`)}
                </div>
                <div class="form-group">
                    <label>выбран вариант</label>
                    <select name="questions[${qIdx}][condition_option_index]" onchange="questions[${qIdx}].condition_option_index = this.value">
                        ${condOptionSelect}
                    </select>
                    ${errFor(`questions.${qIdx}.condition_option_index`)}
                </div>
            </div>
        `;
        container.appendChild(block);
    });
}

function addQuestion() {
    questions.push({
        type: 'single',
        text: '',
        is_required: 1,
        min_choices: 1,
        max_choices: 2,
        scale_max: 5,
        condition_question_index: '',
        condition_option_index: '',
        options: [{text:''}, {text:''}]
    });
    renderQuestions();
}

function removeQuestion(idx) {
    questions.splice(idx, 1);
    renderQuestions();
}

function addOption(qIdx) {
    questions[qIdx].options = questions[qIdx].options || [];
    if (questions[qIdx].options.length < 6) {
        questions[qIdx].options.push({text: ''});
        renderQuestions();
    }
}

function removeOption(qIdx, oIdx) {
    questions[qIdx].options.splice(oIdx, 1);
    renderQuestions();
}

renderQuestions();
</script>
@endsection
