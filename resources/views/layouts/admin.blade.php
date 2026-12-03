<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Админ-панель') — Admin Polls</title>
    <style>
        :root {
            --surface: rgba(255, 255, 255, 0.92);
            --surface-2: #f8fafc;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --danger: #dc2626;
            --danger-hover: #b91c1c;
            --success: #16a34a;
            --warning: #d97706;
            --radius: 12px;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            min-height: 100vh;
            background-color: #eef2ff;
            background-image:
                radial-gradient(at 10% 15%, rgba(99, 102, 241, 0.22) 0px, transparent 50%),
                radial-gradient(at 88% 12%, rgba(34, 211, 238, 0.20) 0px, transparent 48%),
                radial-gradient(at 75% 88%, rgba(168, 85, 247, 0.16) 0px, transparent 50%),
                radial-gradient(rgba(15, 23, 42, 0.06) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 100% 100%, 24px 24px;
            background-attachment: fixed;
            color: var(--text);
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        header {
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(15, 23, 42, 0.92);
            backdrop-filter: blur(12px);
            color: #fff;
            padding: 12px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.15);
        }
        header nav { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
        header nav a {
            color: #cbd5e1;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            padding: 7px 12px;
            border-radius: 7px;
            transition: background 0.15s, color 0.15s;
        }
        header nav a:hover { background: rgba(255,255,255,0.1); color: #fff; }
        header nav a.active { background: rgba(99, 102, 241, 0.4); color: #fff; }
        .brand {
            display: inline-flex; align-items: center; gap: 8px;
            font-weight: 700; font-size: 15.5px; color: #fff;
            margin-right: 14px; letter-spacing: -0.01em;
        }
        .brand-dot {
            width: 10px; height: 10px; border-radius: 3px;
            background: linear-gradient(135deg, #6366f1, #22d3ee);
            display: inline-block;
        }
        .user-pill {
            display: inline-flex; align-items: center; gap: 8px;
            background: rgba(255,255,255,0.09);
            padding: 5px 12px; border-radius: 999px;
            font-size: 12.5px; color: #e2e8f0;
        }
        .container { max-width: 1240px; margin: 28px auto; padding: 0 20px; }
        .card {
            background: var(--surface);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: 0 4px 24px rgba(15, 23, 42, 0.06), 0 1px 3px rgba(15, 23, 42, 0.04);
            margin-bottom: 20px;
        }
        h1 { margin: 0 0 18px; font-size: 22px; font-weight: 700; letter-spacing: -0.02em; color: #0f172a; }
        h2 { margin: 0 0 12px; font-size: 17px; font-weight: 600; color: #1e293b; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 8px 14px; border-radius: 8px; border: 1px solid var(--border);
            font-size: 13px; font-weight: 500; cursor: pointer; text-decoration: none;
            background: #fff; color: #334155; transition: all 0.15s ease;
        }
        .btn:hover { background: #f8fafc; border-color: #cbd5e1; }
        .btn-primary { background: var(--primary); color: #fff; border-color: var(--primary); }
        .btn-primary:hover { background: var(--primary-hover); border-color: var(--primary-hover); }
        .btn-danger { background: var(--danger); color: #fff; border-color: var(--danger); }
        .btn-danger:hover { background: var(--danger-hover); border-color: var(--danger-hover); }
        .btn-success { background: var(--success); color: #fff; border-color: var(--success); }
        .btn-success:hover { filter: brightness(0.94); }
        .btn-warning { background: var(--warning); color: #fff; border-color: var(--warning); }
        .btn-warning:hover { filter: brightness(0.94); }
        .btn-sm { padding: 5px 10px; font-size: 12px; border-radius: 6px; }
        .alert { padding: 13px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 14px; font-weight: 500; }
        .alert-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
        table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13.5px; }
        th, td { text-align: left; padding: 12px 14px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        th {
            background: var(--surface-2); font-weight: 600; font-size: 12px;
            text-transform: uppercase; letter-spacing: 0.04em; color: var(--muted);
            border-top: 1px solid var(--border);
        }
        th:first-child { border-top-left-radius: 8px; }
        th:last-child { border-top-right-radius: 8px; }
        tbody tr { transition: background 0.12s; }
        tbody tr:hover { background: rgba(248, 250, 252, 0.85); }
        input[type="text"], input[type="password"], input[type="number"], input[type="datetime-local"], input[type="date"], select, textarea {
            width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px;
            font-size: 13.5px; font-family: inherit; background: #fff; color: var(--text);
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        input:focus, select:focus, textarea:focus {
            outline: none; border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.14);
        }
        .form-group { margin-bottom: 14px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; color: #334155; }
        .error-text { color: var(--danger); font-size: 12px; margin-top: 4px; font-weight: 500; }
        .badge { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 600; }
        .badge-draft { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .badge-published { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .badge-closed { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .badge-warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .flex { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; align-items: end; background: var(--surface-2); padding: 14px; border-radius: 8px; border: 1px solid var(--border); }
        .pagination { display: flex; gap: 6px; margin-top: 18px; list-style: none; padding: 0; }
        .pagination a, .pagination span { padding: 6px 12px; border: 1px solid var(--border); border-radius: 7px; text-decoration: none; color: #334155; font-size: 13px; background: #fff; }
        .pagination .active span { background: var(--primary); color: #fff; border-color: var(--primary); }
        code { background: #f1f5f9; color: #334155; padding: 2px 7px; border-radius: 5px; font-size: 12.5px; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    @auth
    <header>
        <nav>
            <span class="brand"><span class="brand-dot"></span> Admin Polls</span>
            <a href="{{ route('admin.polls.index') }}" class="{{ request()->routeIs('admin.polls.index', 'admin.polls.create', 'admin.polls.edit', 'admin.polls.links.*', 'admin.polls.responses.*', 'admin.polls.stats.*') ? 'active' : '' }}">Опросы</a>
            <a href="{{ route('admin.polls.deleted') }}" class="{{ request()->routeIs('admin.polls.deleted') ? 'active' : '' }}">Удалённые опросы</a>
            <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">Категории</a>
            <a href="{{ route('admin.audit.index') }}" class="{{ request()->routeIs('admin.audit.*') ? 'active' : '' }}">Журнал действий</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.tokens.index') }}" class="{{ request()->routeIs('admin.tokens.*') ? 'active' : '' }}">API-токены</a>
            @endif
        </nav>
        <div class="flex">
            <span class="user-pill">
                {{ auth()->user()->login }} · {{ auth()->user()->isAdmin() ? 'Администратор' : 'Аналитик' }}
            </span>
            <form method="POST" action="{{ route('admin.logout') }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-sm" style="background: rgba(255,255,255,0.12); color:#fff; border-color: rgba(255,255,255,0.18);">Выйти</button>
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