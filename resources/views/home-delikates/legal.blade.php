<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $document['title'] }} — Домашні делікатеси</title>
    <style>
        body{margin:0;background:#f7f1e8;color:#2d2119;font:17px/1.65 system-ui,sans-serif}main{max-width:780px;margin:0 auto;padding:48px 24px 80px}a{color:#7f2d1f}h1{font-size:clamp(2rem,6vw,3.5rem);line-height:1.05}section{background:#fffaf3;border:1px solid #dfd1c2;border-radius:18px;padding:22px;margin:18px 0}.notice{background:#fff1cd;border-color:#e0bd67}small{color:#765f50}
    </style>
</head>
<body>
<main>
    <a href="{{ route('home-delikates.storefront') }}">← До магазину</a>
    <p><small>Домашні делікатеси · operational MVP</small></p>
    <h1>{{ $document['title'] }}</h1>
    @foreach($document['sections'] as [$heading, $body])
        <section @class(['notice' => $heading === 'Важливо' || $heading === 'Статус документа' || $heading === 'Перед запуском'])>
            <h2>{{ $heading }}</h2>
            <p>{{ $body }}</p>
        </section>
    @endforeach
</main>
</body>
</html>
