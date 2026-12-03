@extends('layouts.admin')
@section('title', 'Ответы на опрос')
@section('content')
<div class="card">
    <div class="flex" style="justify-content: space-between; margin-bottom: 12px;">
        <h1 style="margin:0;">Ответы: {{ $poll->title }}</h1>
        <div class="flex">
            <a href="{{ route('admin.polls.responses.export', array_merge(['poll' => $poll->id], request()->query())) }}" class="btn btn-success">Экспорт CSV</a>
            <a href="{{ route('admin.polls.stats.show', $poll->id) }}" class="btn">Статистика</a>
            <a href="{{ route('admin.polls.index') }}" class="btn">К опросам</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.polls.responses.index', $poll->id) }}" class="filters" style="margin-bottom: 16px;">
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
            <label><input type="checkbox" name="suspicious_only" value="1" @checked(request()->boolean('suspicious_only'))> Только подозрительные</label>
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Применить</button>
            <a href="{{ route('admin.polls.responses.index', $poll->id) }}" class="btn">Сбросить</a>
        </div>
    </form>

    @forelse($responses as $response)
        <div class="card" style="background: {{ $response->is_excluded ? '#fef2f2' : '#f8fafc' }}; margin-bottom: 12px;">
            <div class="flex" style="justify-content: space-between; margin-bottom: 8px;">
                <div>
                    <strong>#{{ $response->id }}</strong> ·
                    {{ $response->submitted_at->copy()->setTimezone(config('app.display_timezone'))->format('d.m.Y H:i:s') }} ·
                    Длительность: <code>{{ $response->formattedDuration() }}</code>
                    @if($response->is_suspicious)
                        <span class="badge badge-warning">подозрительное</span>
                    @endif
                    @if($response->is_excluded)
                        <span class="badge badge-closed">исключённое</span>
                    @endif
                </div>
                @if(auth()->user()->isAdmin() && !$poll->trashed())
                <form method="POST" action="{{ route('admin.polls.responses.exclude', [$poll->id, $response->id]) }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn btn-sm">{{ $response->is_excluded ? 'Вернуть в статистику' : 'Исключить' }}</button>
                </form>
                @endif
            </div>
            <div style="font-size: 13px; color: #475569; margin-bottom: 10px;">
                <strong>Ссылка:</strong>
                @if($response->shortLink)
                    {{ $response->shortLink->name }} (<code>{{ $response->shortLink->code }}</code>)
                    @if($response->shortLink->trashed()) <em>[ссылка удалена]</em> @endif
                @else
                    <em>Ссылка удалена</em>
                @endif
                · <strong>IP:</strong> <code>{{ $response->ip_address }}</code>
                · <strong>User-Agent:</strong> {{ $response->user_agent }}
            </div>
            <ul style="margin:0; padding-left: 18px; font-size: 14px;">
                @foreach($response->answers as $ans)
                    <li>
                        <strong>{{ $ans->question_text_snapshot }}:</strong>
                        @if($ans->selectedOptions->isNotEmpty())
                            {{ $ans->selectedOptions->pluck('option_text_snapshot')->implode(', ') }}
                        @elseif($ans->scale_value !== null)
                            {{ $ans->scale_value }}
                        @else
                            {{ $ans->text_value }}
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @empty
        <p>Ответов пока нет.</p>
    @endforelse

    {{ $responses->links() }}
</div>
@endsection
