@extends('layouts.admin')
@section('title', 'Вход в админ-панель')
@section('content')
<div style="max-width: 400px; margin: 60px auto;">
    <div class="card">
        <h1>Вход в админ-панель</h1>
        <form method="POST" action="{{ route('admin.login.submit') }}">
            @csrf
            <div class="form-group">
                <label for="login">Логин</label>
                <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus>
                @error('login')
                    <div class="error-text">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" required>
                @error('password')
                    <div class="error-text">{{ $message }}</div>
                @enderror
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Войти</button>
        </form>
    </div>
</div>
@endsection
