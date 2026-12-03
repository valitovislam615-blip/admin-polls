@extends('layouts.admin')
@section('title', 'Журнал действий')
@section('content')
<div class="card">
    <h1>Журнал действий</h1>
    <form method="GET" action="{{ route('admin.audit.index') }}" class="filters" style="margin-bottom: 16px;">
        <div>
            <label>Пользователь</label>
            <select name="user_id">
                <option value="">Все</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->login }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Сущность</label>
            <select name="auditable_type">
                <option value="">Все</option>
                @foreach($entityTypes as $type)
                    <option value="{{ $type }}" @selected(request('auditable_type') === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Дата с</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}">
        </div>
        <div>
            <label>Дата по</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}">
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Применить</button>
            <a href="{{ route('admin.audit.index') }}" class="btn">Сбросить</a>
        </div>
    </form>

    <table>
        <thead>
            <tr>
                <th>Дата и время (Asia/Almaty)</th>
                <th>Пользователь</th>
                <th>IP</th>
                <th>Действие</th>
                <th>Сущность</th>
                <th>Изменения</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
            <tr>
                <td>{{ $log->created_at->copy()->setTimezone(config('app.display_timezone'))->format('d.m.Y H:i:s') }}</td>
                <td>{{ $log->user?->login ?? 'Система' }}</td>
                <td><code>{{ $log->ip_address }}</code></td>
                <td>{{ $log->action }}</td>
                <td>{{ $log->auditable_type }} #{{ $log->auditable_id }}</td>
                <td style="max-width: 380px; word-break: break-word;">
                    @if($log->old_values)
                        <div><strong>Было:</strong> <code>{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</code></div>
                    @endif
                    @if($log->new_values)
                        <div><strong>Стало:</strong> <code>{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</code></div>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="6">Записей нет.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $logs->links() }}
</div>
@endsection
