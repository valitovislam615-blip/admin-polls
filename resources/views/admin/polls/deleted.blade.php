@extends('layouts.admin')
@section('title', 'Удалённые опросы')
@section('content')
<div class="card">
    <h1>Удалённые опросы</h1>
    <p style="color:#64748b; font-size:14px;">Удалённые опросы недоступны для прохождения и восстановления. Ответы и статистика доступны только для просмотра.</p>

    <table>
        <thead>
            <tr>
                <th>Заголовок</th>
                <th>Категория</th>
                <th>Ответов</th>
                <th>Удалён (Asia/Almaty)</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            @forelse($polls as $poll)
            <tr>
                <td>{{ $poll->title }}</td>
                <td>{{ $poll->category?->title }}</td>
                <td>{{ $poll->responses_count }}</td>
                <td>{{ $poll->deleted_at->copy()->setTimezone(config('app.display_timezone'))->format('d.m.Y H:i') }}</td>
                <td>
                    <div class="flex">
                        <a href="{{ route('admin.polls.responses.index', $poll->id) }}" class="btn btn-sm">Ответы</a>
                        <a href="{{ route('admin.polls.stats.show', $poll->id) }}" class="btn btn-sm">Статистика</a>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="5">Удалённых опросов нет.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $polls->links() }}
</div>
@endsection
