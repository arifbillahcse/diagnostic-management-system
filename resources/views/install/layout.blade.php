<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Install | Diagnostic Center Management System</title>
<style>
    :root { --g: #1A7F66; --gd: #145F4E; --nv: #14403A; --bg: #F3F7F5; --ln: #DCE7E2; --mu: #4A5F59; --bad: #B42318; }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--bg); color: #111827; font: 16px/1.55 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
    header { background: var(--nv); color: #fff; padding: 18px 20px; }
    header b { font-size: 1.15rem; }
    main { max-width: 760px; margin: 24px auto 60px; padding: 0 16px; }
    .steps { display: flex; gap: 6px; margin-bottom: 18px; font-size: .85rem; color: var(--mu); flex-wrap: wrap; }
    .steps span { padding: 4px 10px; border-radius: 99px; background: #E4EDE9; }
    .steps .on { background: var(--g); color: #fff; font-weight: 600; }
    .card { background: #fff; border: 1px solid var(--ln); border-radius: 12px; padding: 24px; box-shadow: 0 1px 2px rgba(16,24,40,.05); }
    h1 { font-size: 1.5rem; margin: 0 0 6px; color: var(--nv); }
    p { margin: 0 0 12px; color: var(--mu); }
    label { display: block; font-weight: 600; margin: 14px 0 4px; font-size: .92rem; }
    input { width: 100%; padding: 10px 12px; border: 1px solid #C9D8D2; border-radius: 8px; font: inherit; }
    input:focus { outline: 2px solid rgba(26,127,102,.35); border-color: var(--g); }
    .row { display: grid; grid-template-columns: 1fr 120px; gap: 10px; }
    small { color: var(--mu); display: block; margin-top: 3px; }
    .btn { display: inline-block; margin-top: 18px; padding: 11px 22px; border: 0; border-radius: 8px; background: var(--g); color: #fff; font: 600 1rem inherit; cursor: pointer; text-decoration: none; }
    .btn:hover { background: var(--gd); }
    .btn[disabled] { opacity: .5; cursor: not-allowed; }
    .err { background: #FEF3F2; border: 1px solid #FDA29B; color: var(--bad); border-radius: 8px; padding: 10px 14px; margin: 12px 0; }
    .ok { color: var(--g); font-weight: 700; } .no { color: var(--bad); font-weight: 700; }
    ul.checks { list-style: none; padding: 0; margin: 12px 0; }
    ul.checks li { padding: 7px 0; border-top: 1px solid var(--ln); }
    ul.checks small { margin-left: 22px; }
    code, pre { background: #EEF3F1; border-radius: 6px; padding: 2px 6px; font: .9rem ui-monospace, Menlo, Consolas, monospace; word-break: break-all; }
    pre { padding: 10px 12px; white-space: pre-wrap; margin: 6px 0 12px; }
    .warn { background: #FFF7E6; border: 1px solid #F5D08A; border-radius: 8px; padding: 10px 14px; color: #5A4100; margin: 12px 0; }
    hr { border: 0; border-top: 1px solid var(--ln); margin: 20px 0; }
</style>
</head>
<body>
<header><b>Diagnostic Center Management System</b> &nbsp; Installation</header>
<main>
    <div class="steps">
        @foreach (['1 Check', '2 Databases', '3 Clinic and owner', '4 Done'] as $i => $label)
            <span class="{{ $step === $i + 1 ? 'on' : '' }}">{{ $label }}</span>
        @endforeach
    </div>
    <div class="card">
        @yield('content')
    </div>
</main>
</body>
</html>
