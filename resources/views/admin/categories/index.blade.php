@extends('layouts.admin')
@section('title', 'Категории')
@section('content')
<div class="card">
    <h1>Категории</h1>

    @if(auth()->user()->isAdmin())
    <form method="POST" action="{{ route('admin.categories.store') }}" class="flex" style="margin-bottom: 20px;">
        @csrf
        <div style="flex:1; min-width: 220px;">
            <input type="text" name="title" value="{{ old('title') }}" placeholder="Новая категория (мин. 3 символа)" required>
            @error('title')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>
        <button type="submit" class="btn btn-primary">Добавить категорию</button>
    </form>
    @endif

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Заголовок</th>
                <th>Опросов</th>
                @if(auth()->user()->isAdmin())
                    <th>Действия</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($categories as $category)
            <tr>
                <td>{{ $category->id }}</td>
                <td>
                    @if(auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="flex">
                            @csrf
                            @method('PUT')
                            <input type="text" name="title" value="{{ $category->title }}" style="max-width: 280px;" required>
                            <button type="submit" class="btn btn-sm">Сохранить</button>
                        </form>
                    @else
                        {{ $category->title }}
                    @endif
                </td>
                <td>{{ $category->polls_count }}</td>
                @if(auth()->user()->isAdmin())
                <td>
                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Удалить категорию?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Удалить</button>
                    </form>
                </td>
                @endif
            </tr>
            @empty
            <tr><td colspan="4">Категорий пока нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
