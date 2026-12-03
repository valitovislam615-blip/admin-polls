<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Админ-панель') — Admin Polls</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; margin: 0; background: #f4f6f9; color: #1f2937; line-height: 1.5; }
        header { background: #1e293b; color: #fff; padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        header nav { display: flex; gap: 16px; align-items: center; flex-wrap: wrap; }
        header a { color: #cbd5e1; text-decoration: none; font-size: 14px; font-weight: 500; }
        header a:hover, header a.active { color: #fff; text-decoration: underline; }
        .brand { font-weight: 700; font-size: 16px; color: #fff; margin-right: 12px; }
        .container { max-width: 1180px; margin: 24px auto; padding: 0 16px; }
        .card { background: #fff; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); margin-bottom: 20px; }
        h1 { margin: 0 0 16px; font-size: 22px; }
        h2 { margin: 0 0 12px; font-size: 18px; }
        .btn { display: inline-block; padding: 7px 14px; border-radius: 6px; border: 1px solid transparent; font-size: 13px; font-weight: 500; cursor: pointer; text-decoration: none; background: #e2e8f0; color: #1e293b; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-danger { background: #dc2626; color: #fff; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-success { background: #16a34a; color: #fff; }
        .btn-warning { background: #d97706; color: #fff; }
        .btn-sm { padding: 4px 10px; font-size: 12px; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .alert-info { background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        th { background: #f8fafc; font-weight: 600; color: #475569; }
        input[type="text"], input[type="password"], input[type="number"], input[type="datetime-local"], input[type="date"], select, textarea {
            width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; font-family: inherit;
        }
        .form-group { margin-bottom: 14px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #334155; }
        .error-text { color: #dc2626; font-size: 12px; margin-top: 4px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge-draft { background: #e2e8f0; color: #475569; }
        .badge-published { background: #dcfce7; color: #166534; }
        .badge-closed { background: #fee2e2; color: #991b1b; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .flex { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; align-items: end; }
        .pagination { display: flex; gap: 6px; margin-top: 16px; list-style: none; padding: 0; }
        .pagination a, .pagination span { padding: 6px 12px; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #1e293b; font-size: 13px; }
        .pagination .active span { background: #2563eb; color: #fff; border-color: #2563eb; }
        code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 13px; }
    </style>
</head>
<body>
    @auth
    <header>
        <nav>
            <span class="brand">Admin Polls</span>
            <a href="{{ route('admin.polls.index') }}">Опросы</a>
            <a href="{{ route('admin.polls.deleted') }}">Удалённые опросы</a>
            <a href="{{ route('admin.categories.index') }}">Категории</a>
            <a href="{{ route('admin.audit.index') }}">Журнал действий</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.tokens.index') }}">API-токены</a>
            @endif
        </nav>
        <div class="flex">
            <span style="font-size: 13px; color: #cbd5e1;">
                {{ auth()->user()->login }} ({{ auth()->user()->isAdmin() ? 'Администратор' : 'Аналитик' }})
            </span>
            <form method="POST" action="{{ route('admin.logout') }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-sm">Выйти</button>
            </form>
        </div>
    </header>
    @endauth

    <div class="container">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if(session('created_link_url'))
            <div class="alert alert-info">
                Сгенерированная ссылка: <strong><a href="{{ session('created_link_url') }}" target="_blank">{{ session('created_link_url') }}</a></strong>
            </div>
        @endif
        @if(session('plain_token'))
            <div class="alert alert-info">
                Новый API-токен (сохраните его сейчас, повторно он не будет показан):
                <br><code>{{ session('plain_token') }}</code>
            </div>
        @endif

        @yield('content')
    </div>
</body>
</html>
