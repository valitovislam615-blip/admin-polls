<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Опрос')</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            min-height: 100vh;
            background-color: #e0e7ff;
            background-image:
                radial-gradient(at 15% 20%, rgba(99, 102, 241, 0.28) 0px, transparent 50%),
                radial-gradient(at 85% 15%, rgba(56, 189, 248, 0.25) 0px, transparent 48%),
                radial-gradient(at 70% 85%, rgba(168, 85, 247, 0.22) 0px, transparent 50%),
                radial-gradient(rgba(15, 23, 42, 0.06) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 100% 100%, 24px 24px;
            background-attachment: fixed;
            color: #0f172a;
            line-height: 1.55;
            padding: 36px 16px;
            -webkit-font-smoothing: antialiased;
        }
        .wrap { max-width: 740px; margin: 0 auto; }
        .card {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.85);
            border-top: 5px solid #4f46e5;
            border-radius: 16px;
            padding: 34px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.10);
        }
        h1 { margin: 0 0 10px; font-size: 25px; font-weight: 700; letter-spacing: -0.02em; color: #0f172a; }
        .meta {
            display: inline-block; background: #eef2ff; color: #4338ca;
            font-size: 12px; font-weight: 600; padding: 4px 10px;
            border-radius: 999px; margin-bottom: 12px;
        }
        .desc { color: #475569; margin: 0 0 24px; font-size: 15px; }
        .question-block { border-top: 1px solid #e2e8f0; padding: 20px 0; }
        .question-title { font-weight: 600; margin-bottom: 12px; font-size: 16px; color: #1e293b; }
        .required-mark { color: #dc2626; margin-left: 2px; }
        .option-label {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px; margin-bottom: 8px;
            border: 1px solid #e2e8f0; border-radius: 9px;
            cursor: pointer; font-weight: 400; background: #fff;
            transition: border-color 0.15s, background 0.15s;
        }
        .option-label:hover { background: #f8fafc; border-color: #cbd5e1; }
        .option-label:has(input:checked) { background: #eef2ff; border-color: #6366f1; color: #312e81; font-weight: 500; }
        .option-label input { accent-color: #4f46e5; width: 16px; height: 16px; }
        .scale-row { display: flex; gap: 8px; flex-wrap: wrap; }
        .scale-item {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            min-width: 46px; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 9px;
            cursor: pointer; background: #fff; font-weight: 600; transition: all 0.15s;
        }
        .scale-item:hover { background: #f8fafc; border-color: #94a3b8; }
        .scale-item:has(input:checked) { background: #4f46e5; border-color: #4f46e5; color: #fff; }
        .scale-item input { accent-color: #4f46e5; margin-bottom: 4px; }
        textarea {
            width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 9px;
            font-family: inherit; font-size: 14px; transition: border-color 0.15s, box-shadow 0.15s;
        }
        textarea:focus { outline: none; border-color: #4f46e5; box-shadow: 0 0 0 3px rgba(79,70,229,0.14); }
        .error-text { color: #dc2626; font-size: 13px; margin-top: 6px; font-weight: 500; }
        .btn-submit {
            margin-top: 24px; padding: 12px 26px; background: #4f46e5; color: #fff;
            border: none; border-radius: 9px; font-size: 15px; font-weight: 600;
            cursor: pointer; transition: background 0.15s;
        }
        .btn-submit:hover:not(:disabled) { background: #4338ca; }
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