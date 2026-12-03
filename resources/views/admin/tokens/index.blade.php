@extends('layouts.admin')
@section('title', 'API-токены')
@section('content')
<div class="card">
    <h1>API-токены</h1>
    <form method="POST" action="{{ route('admin.tokens.store') }}" class="flex" style="margin-bottom: 20px;">
        @csrf
        <div style="flex:1; min-width: 240px;">
            <input type="text" name="name" value="{{ old('name') }}" placeholder="Название токена (например, BI-система)" required>
            @error('name')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>
        <button type="submit" class="btn btn-primary">Создать токен</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Название</th>
                <th>Создан</th>
                <th>Последнее использование</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tokens as $token)
            <tr>
                <td>{{ $token->name }}</td>
                <td>{{ $token->created_at->copy()->setTimezone(config('app.display_timezone'))->format('d.m.Y H:i') }}</td>
                <td>{{ $token->last_used_at ? $token->last_used_at->copy()->setTimezone(config('app.display_timezone'))->format('d.m.Y H:i') : '—' }}</td>
                <td>
                    @if($token->isRevoked())
                        <span class="badge badge-closed">Отозван</span>
                    @else
                        <span class="badge badge-published">Активен</span>
                    @endif
                </td>
                <td>
                    @if(!$token->isRevoked())
                    <form method="POST" action="{{ route('admin.tokens.revoke', $token) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Отозвать</button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="5">Токенов пока нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
