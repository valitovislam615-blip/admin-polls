@extends('layouts.admin')
@section('title', 'Статистика опроса')
@section('content')
@php use App\Services\PollStatisticsService; @endphp
<div class="card">
    <div class="flex" style="justify-content: space-between; margin-bottom: 12px;">
        <h1 style="margin:0;">Статистика: {{ $poll->title }}</h1>
        <div class="flex">
            <a href="{{ route('admin.polls.responses.index', $poll->id) }}" class="btn">Ответы</a>
            <a href="{{ route('admin.polls.index') }}" class="btn">К опросам</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.polls.stats.show', $poll->id) }}" class="filters" style="margin-bottom: 16px;">
        <div>
            <label>Короткая ссылка</label>
            <select name="short_link_id">
                <option value="">Все</option>
                @foreach($poll->shortLinks as $link)
                    <option value="{{ $link->id }}" @selected(request('short_link_id') == $link->id)>
                        {{ $link->name }} ({{ $link->code }}) {{ $link->trashed() ? '[удалена]' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Дата с (Asia/Almaty)</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}">
        </div>
        <div>
            <label>Дата по (Asia/Almaty)</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}">
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Применить</button>
            <a href="{{ route('admin.polls.stats.show', $poll->id) }}" class="btn">Сбросить</a>
        </div>
    </form>

    <p><strong>Всего учтённых прохождений:</strong> {{ $stats['poll']['responses_count'] }}</p>

    @foreach($stats['questions'] as $q)
        <div class="card" style="background: #f8fafc;">
            <h2 style="font-size: 16px;">
                {{ $q['text'] }} — ответили {{ $q['answered'] }}
                @if($q['skipped'] !== null)
                    <span style="font-weight:400; color:#64748b; font-size:13px;">(пропусков: {{ $q['skipped'] }})</span>
                @endif
            </h2>

            @if($q['type'] === 'single')
                <ul style="margin:0; padding-left: 18px;">
                    @foreach($q['options'] as $opt)
                        <li>{{ $opt['text'] }} – {{ PollStatisticsService::pluralizeAnswers($opt['count']) }} ({{ $opt['percent'] }} %)</li>
                    @endforeach
                </ul>
            @elseif($q['type'] === 'multiple')
                <p style="font-size:12px; color:#64748b; margin-top:0;">Процент считается от числа респондентов, ответивших на этот вопрос (сумма может превышать 100 %).</p>
                <ul style="margin:0; padding-left: 18px;">
                    @foreach($q['options'] as $opt)
                        <li>{{ $opt['text'] }} – {{ PollStatisticsService::pluralizeAnswers($opt['count']) }} ({{ $opt['percent'] }} %)</li>
                    @endforeach
                </ul>
            @elseif($q['type'] === 'scale')
                <p><strong>Среднее:</strong> {{ number_format($q['average'], 2, '.', '') }} · <strong>Медиана:</strong> {{ $q['median'] }}</p>
                <ul style="margin:0; padding-left: 18px;">
                    @foreach($q['distribution'] as $val => $cnt)
                        <li>Оценка {{ $val }}: {{ PollStatisticsService::pluralizeAnswers($cnt) }}</li>
                    @endforeach
                </ul>
            @elseif($q['type'] === 'text')
                <p style="font-size:13px; color:#64748b;">Последние 10 ответов:</p>
                @if(!empty($q['latest_answers']))
                    <ul style="margin:0; padding-left: 18px;">
                        @foreach($q['latest_answers'] as $txt)
                            <li>{{ $txt }}</li>
                        @endforeach
                    </ul>
                @else
                    <p style="color:#64748b;">Текстовых ответов нет.</p>
                @endif
            @endif
        </div>
    @endforeach
</div>
@endsection
