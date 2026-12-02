<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Two-factor authentication</title>
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #0f172a; color: #e2e8f0; }
        .card { max-width: 24rem; margin: 6rem auto; background: #1e293b; border: 1px solid #334155; border-radius: 1rem; padding: 2rem; box-shadow: 0 20px 40px rgba(0,0,0,.4); }
        h1 { font-size: 1.25rem; margin: 0 0 .5rem; }
        p { color: #94a3b8; font-size: .875rem; margin: 0 0 1.5rem; }
        label { display: block; font-size: .8rem; margin-bottom: .4rem; color: #cbd5e1; }
        input { width: 100%; box-sizing: border-box; padding: .65rem .75rem; border-radius: .5rem; border: 1px solid #475569; background: #0f172a; color: #fff; font-family: ui-monospace, monospace; letter-spacing: .2em; font-size: 1rem; }
        button { width: 100%; margin-top: 1.25rem; padding: .7rem; border: 0; border-radius: .5rem; background: #2563eb; color: #fff; font-weight: 600; cursor: pointer; }
        .error { color: #fca5a5; font-size: .8rem; margin-top: .75rem; }
    </style>
</head>
<body>
    <main class="card">
        <h1>Two-factor authentication</h1>
        <p>Enter the 6-digit code from your authenticator app to continue.</p>
        @if($errors->any())
            <p class="error">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ route('two-factor.challenge') }}">
            @csrf
            <label for="code">Authentication code</label>
            <input id="code" inputmode="numeric" name="code" required autofocus />
            <button type="submit">Verify</button>
        </form>
    </main>
</body>
</html>