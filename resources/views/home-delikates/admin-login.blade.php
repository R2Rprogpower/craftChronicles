<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вхід до адміністрування — Домашні делікатеси</title>
    <style>
        :root { color-scheme: light; --ink:#261b16; --wine:#6e231f; --cream:#faf5eb; --line:#dfd4c3; }
        * { box-sizing:border-box; }
        body { min-height:100vh; margin:0; display:grid; place-items:center; padding:24px; font-family:Inter,system-ui,sans-serif; color:var(--ink); background:radial-gradient(circle at top,#fff8e9,#eadcc7); }
        main { width:min(440px,100%); padding:32px; background:white; border:1px solid var(--line); border-radius:22px; box-shadow:0 18px 55px #3b201d20; }
        h1 { margin:0 0 8px; font:700 2rem Georgia,serif; }
        p { color:#78665d; line-height:1.5; }
        form { display:grid; gap:16px; margin-top:24px; }
        label { display:grid; gap:7px; font-weight:700; }
        input { width:100%; padding:12px 14px; border:1px solid var(--line); border-radius:11px; font:inherit; }
        button { padding:13px 16px; border:0; border-radius:11px; color:white; background:var(--wine); font:800 1rem Inter,system-ui,sans-serif; cursor:pointer; }
        .errors { padding:12px 14px; color:#7f1f1a; background:#f8d9d5; border-radius:11px; }
        a { display:block; margin-top:18px; color:var(--wine); text-align:center; }
    </style>
</head>
<body>
<main>
    <h1>Адміністрування</h1>
    <p>Увійдіть, щоб керувати каталогом, замовленнями та B2B-заявками.</p>
    @if ($errors->any()) <div class="errors">{{ $errors->first() }}</div> @endif
    <form method="post" action="{{ route('home-delikates.admin.login.store') }}">
        @csrf
        <label>Логін<input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus></label>
        <label>Пароль<input type="password" name="password" autocomplete="current-password" required></label>
        <button>Увійти</button>
    </form>
    <a href="{{ route('home-delikates.storefront') }}">← Повернутися до магазину</a>
</main>
</body>
</html>
