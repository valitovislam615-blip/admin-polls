@extends('layouts.admin')
@section('title', 'Опросы')
@section('content')
<div class="card">
    <div class="flex" style="justify-content: space-between; margin-bottom: 16px;">
        <h1 style="margin:0;">Опросы</h1>
        @if(auth()->user()->isAdmin())
            <a href="{{ route('admin.polls.create') }}" class="btn btn-primary">+ Создать опрос</a>
        @endif
    </div>

    <form method="GET" action="{{ route('admin.polls.index') }}" class="filters" style="margin-bottom: 16px;">
        <div>
            <label>Поиск по заголовку</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Введите название...">
        </div>
        <div>
            <label>Категория</label>
            <select name="category_id">
                <option value="">Все</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->title }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Статус</label>
            <select name="status">
                <option value="">Все</option>
                <option value="draft" @selected(request('status') === 'draft')>Черновик</option>
                <option value="published" @selected(request('status') === 'published')>Опубликован</option>
                <option value="closed" @selected(request('status') === 'closed')>Закрыт</option>
            </select>
        </div>
        <div>
            <label>Сортировка</label>
            <select name="sort">
                <option value="created_at" @selected(request('sort', 'created_at') === 'created_at')>По дате создания</option>
                <option value="responses_count" @selected(request('sort') === 'responses_count')>По количеству ответов</option>
            </select>
        </div>
        <div>
            <label>Порядок</label>
            <select name="direction">
                <option value="desc" @selected(request('direction', 'desc') === 'desc')>По убыванию</option>
                <option value="asc" @selected(request('direction') === 'asc')>По возрастанию</option>
            </select>
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Найти</button>
            <a href="{{ route('admin.polls.index') }}" class="btn">Сбросить</a>
        </div>
    </form>

    <table>
        <thead>
            <tr>
                <th>Заголовок</th>
                <th>Категория</th>
                <th>Статус</th>
                <th>Ответов</th>
                <th>Создан (Asia/Almaty)</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            @forelse($polls as $poll)
            <tr>
                <td><strong>{{ $poll->title }}</strong></td>
                <td>{{ $poll->category?->title }}</td>
                <td><span class="badge badge-{{ $poll->status }}">{{ $poll->statusLabel() }}</span></td>
                <td>{{ $poll->responses_count }}</td>
                <td>{{ $poll->created_at->copy()->setTimezone(config('app.display_timezone'))->format('d.m.Y H:i') }}</td>
                <td>
                    <div class="flex">
                        <a href="{{ route('admin.polls.links.index', $poll) }}" class="btn btn-sm">Ссылки</a>
                        <a href="{{ route('admin.polls.responses.index', $poll) }}" class="btn btn-sm">Ответы</a>
                        <a href="{{ route('admin.polls.stats.show', $poll) }}" class="btn btn-sm">Статистика</a>
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.polls.edit', $poll) }}" class="btn btn-sm">Редактировать</a>
                            @if($poll->isDraft() || ($poll->isClosed() && $poll->canBeRepublished()))
                                <form method="POST" action="{{ route('admin.polls.status', $poll) }}" style="margin:0;">
                                    @csrf
                                    <input type="hidden" name="status" value="published">
                                    <button type="submit" class="btn btn-success btn-sm">Опубликовать</button>
                                </form>
                            @elseif($poll->isPublished())
                                <form method="POST" action="{{ route('admin.polls.status', $poll) }}" style="margin:0;">
                                    @csrf
                                    <input type="hidden" name="status" value="closed">
                                    <button type="submit" class="btn btn-warning btn-sm">Закрыть</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.polls.copy', $poll) }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="btn btn-sm">Копировать</button>
                            </form>
                            <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}" onsubmit="return confirm('Удалить опрос?');" style="margin:0;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Удалить</button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="6">Опросы не найдены.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $polls->links() }}
</div>
@endsection
