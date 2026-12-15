<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Authentication — Restaurant POS</title>
    <link href="https://fonts.googleapis.com/css2?family=Mada:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Mada", sans-serif; }
        body { background: #0b0f17; color: #f1f5f9; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; }
        .card { width: 100%; max-width: 420px; background: #161e2e; border: 1px solid #222d42; border-radius: 16px; padding: 2rem; }
        h1 { font-size: 1.35rem; font-weight: 800; color: #9ec63b; margin-bottom: 0.4rem; }
        p { color: #94a3b8; font-size: 0.9rem; margin-bottom: 1.25rem; }
        input { width: 100%; min-height: 48px; padding: 0.75rem 1rem; border-radius: 10px; border: 1px solid #222d42; background: #0b0f17; color: #f1f5f9; font-size: 1.15rem; text-align: center; letter-spacing: 0.25em; }
        button { width: 100%; min-height: 48px; margin-top: 1rem; border-radius: 10px; border: none; background: #9ec63b; color: #0b0f17; font-weight: 800; font-size: 1rem; cursor: pointer; }
        .err { margin-top: 0.75rem; color: #fca5a5; font-size: 0.875rem; font-weight: 600; }
    </style>
</head>
<body>
<main class="card">
    <h1>Two-Factor Verification</h1>
    <p>Enter the 6-digit code from Google Authenticator or a backup recovery code.</p>
    <form method="POST" action="{{ route('admin.two-factor.verify') }}">
        @csrf
        <label for="code" style="display:none;">Verification Code</label>
        <input id="code" name="code" type="text" autocomplete="one-time-code" placeholder="000000" required autofocus>
        @error('code')
            <div class="err" role="alert">{{ $message }}</div>
        @enderror
        <button type="submit">Verify &amp; Sign In</button>
    </form>
</main>
</body>
</html>
