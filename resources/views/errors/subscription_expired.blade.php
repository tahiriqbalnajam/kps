<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription expired | IDLSchool</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f1f5f9; color: #0f172a; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        .card { background: #fff; max-width: 480px; width: 100%; border-radius: 16px; padding: 2.5rem 2rem; text-align: center; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08); }
        .icon { width: 64px; height: 64px; border-radius: 50%; background: #fef2f2; color: #dc2626; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem; font-size: 2rem; font-weight: 700; }
        h1 { font-size: 1.4rem; margin-bottom: 0.75rem; }
        p { color: #475569; line-height: 1.6; font-size: 0.95rem; }
        .meta { margin-top: 1.25rem; font-size: 0.85rem; color: #64748b; }
        .meta strong { color: #0f172a; }
        .phone { display: inline-block; margin-top: 0.5rem; padding: 0.7rem 1.5rem; border-radius: 10px; background: #2563eb; color: #fff; font-size: 1.15rem; font-weight: 700; text-decoration: none; letter-spacing: 0.03em; }
        .phone:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">!</div>
        <h1>Subscription expired</h1>
        <p>This school's IDLSchool subscription has expired, so access is paused. Your data is safe and will be available again as soon as the subscription is renewed.</p>
        <p class="meta">
            School: <strong>{{ $school }}</strong><br>
            Expired on: <strong>{{ $expiredOn->format('d M Y') }}</strong>
        </p>
        @php($phone = config('app.support_phone'))
        <p class="meta">To renew, please call</p>
        <a class="phone" href="tel:{{ preg_replace('/\D+/', '', $phone) }}">{{ $phone }}</a>
    </div>
</body>
</html>
