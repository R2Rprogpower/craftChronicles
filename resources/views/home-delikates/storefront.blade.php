<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Крафтові ковбаси та копченості від виробника з доставкою Новою поштою.">
    <title>Вкусный узелёк — крафтові делікатеси</title>
    @viteReactRefresh
    @vite(['resources/js/home-delikates/main.jsx', 'resources/css/home-delikates.css'])
</head>
<body>
    <div id="home-delikates-root"></div>
    <noscript>Для роботи магазину потрібен JavaScript.</noscript>
</body>
</html>
