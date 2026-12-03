<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Опрос')</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; line-height: 1.5; }
        .wrap { max-width: 720px; margin: 36px auto; padding: 0 16px; }
        .card { background: #fff; border-radius: 10px; padding: 28px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1 { margin: 0 0 8px; font-size: 24px; }
        .meta { color: #64748b; font-size: 13px; margin-bottom: 12px; }
        .desc { color: #334155; margin-bottom: 24px; }
        .question-block { border-top: 1px solid #e2e8f0; padding: 18px 0; }
        .question-title { font-weight: 600; margin-bottom: 10px; font-size: 16px; }
        .required-mark { color: #dc2626; }
        .option-label { display: flex; align-items: center; gap: 8px; padding: 6px 0; cursor: pointer; font-weight: 400; }
        .scale-row { display: flex; gap: 10px; flex-wrap: wrap; }
        .scale-item { display: flex; flex-direction: column; align-items: center; gap: 4px; cursor: pointer; padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 6px; }
        textarea { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; font-size: 14px; }
        .error-text { color: #dc2626; font-size: 13px; margin-top: 6px; }
        .btn-submit { margin-top: 20px; padding: 11px 22px; background: #2563eb; color: #fff; border: none; border-radius: 6px; font-size: 15px; font-weight: 600; cursor: pointer; }
        .btn-submit:disabled { background: #94a3b8; cursor: not-allowed; }
        .hidden-question { display: none; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            @yield('content')
        </div>
    </div>
</body>
</html>
