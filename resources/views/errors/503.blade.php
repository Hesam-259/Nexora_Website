<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>در حال به‌روزرسانی | {{ setting('site_name', 'Nexora') }}</title>
    <meta name="robots" content="noindex">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        :root { color-scheme: dark; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #05060a; color: #f4f5fa; font-family: 'Vazirmatn', Tahoma, system-ui, sans-serif; padding: 24px; text-align: center; }
        .glow { position: fixed; inset: 0; background: radial-gradient(circle at 30% 20%, rgba(124,92,255,.35), transparent 50%), radial-gradient(circle at 75% 80%, rgba(34,211,238,.18), transparent 50%); pointer-events: none; }
        .box { position: relative; max-width: 480px; padding: 40px 32px; border-radius: 24px; background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.1); backdrop-filter: blur(16px); }
        img { width: 72px; height: 72px; border-radius: 18px; }
        h1 { margin: 20px 0 10px; font-size: 24px; }
        p { margin: 0; color: #9aa3b8; line-height: 2; font-size: 14px; }
    </style>
</head>
<body>
    <div class="glow"></div>
    <div class="box">
        <img src="{{ asset('images/logo-mark.svg') }}" alt="Nexora">
        <h1>سایت در حال به‌روزرسانی است</h1>
        <p>ما به‌زودی برمی‌گردیم. لطفاً چند دقیقه دیگر دوباره مراجعه کنید. از صبر شما سپاسگزاریم.</p>
    </div>
</body>
</html>
