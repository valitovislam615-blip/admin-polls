@extends('layouts.admin')
@section('title', 'Короткие ссылки')
@section('content')
<div class="card">
    <div class="flex" style="justify-content: space-between; margin-bottom: 12px;">
        <h1 style="margin:0;">Короткие ссылки: {{ $poll->title }}</h1>
        <a href="{{ route('admin.polls.index') }}" class="btn">Назад к опросам</a>
    </div>

    @if(auth()->user()->isAdmin())
    <form method="POST" action="{{ route('admin.polls.links.store', $poll) }}" class="filters" style="margin-bottom: 20px;">
        @csrf
        <div>
            <label>Название</label>
            <input type="text" name="name" value="{{ old('name') }}" placeholder="Например, Рассылка в Telegram" required>
            @error('name') <div class="error-text">{{ $message }}</div> @enderror
        </div>
        <div>
            <label>Лимит прохождений</label>
            <input type="number" name="max_responses" min="1" value="{{ old('max_responses') }}" placeholder="Без лимита">
            @error('max_responses') <div class="error-text">{{ $message }}</div> @enderror
        </div>
        <div>
            <label>Срок действия (Asia/Almaty)</label>
            <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}">
            @error('expires_at') <div class="error-text">{{ $message }}</div> @enderror
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Создать ссылку</button>
        </div>
    </form>
    @endif

    <table>
        <thead>
            <tr>
                <th>URL</th>
                <th>Название</th>
                <th>Переходы</th>
                <th>Прохождения</th>
                <th>Конверсия</th>
                <th>Остаток лимита</th>
                <th>Статус</th>
                @if(auth()->user()->isAdmin())
                    <th>Действия</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($links as $link)
            <tr>
                <td><code>{{ url('/' . $link->code) }}</code></td>
                <td>{{ $link->name }}</td>
                <td>{{ $link->clicks_count }}</td>
                <td>{{ $link->responses_count }}</td>
                <td>{{ $link->conversionFormatted() }}</td>
                <td>{{ $link->remainingLimit() }}</td>
                <td><span class="badge badge-draft">{{ $link->statusLabel() }}</span></td>
                @if(auth()->user()->isAdmin())
                <td>
                    <div class="flex">
                        <form method="POST" action="{{ route('admin.polls.links.toggle', [$poll, $link]) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="btn btn-sm">{{ $link->is_active ? 'Деактивировать' : 'Активировать' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.polls.links.destroy', [$poll, $link]) }}" onsubmit="return confirm('Удалить ссылку безвозвратно?');" style="margin:0;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Удалить</button>
                        </form>
                    </div>
                </td>
                @endif
            </tr>
            @empty
            <tr><td colspan="8">Коротких ссылок пока нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
