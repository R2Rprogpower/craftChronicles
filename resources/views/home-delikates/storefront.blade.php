<!doctype html>
<html lang="{{ $store['locale'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">
    @unless(config('home-delikates.seo.indexing_enabled'))<meta name="robots" content="noindex,nofollow">@endunless
    <meta property="og:type" content="{{ $product ? 'product' : 'website' }}">
    <meta property="og:site_name" content="{{ $store['name'] }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    @if($image)<meta property="og:image" content="{{ $image }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">
    @if($image)<meta name="twitter:image" content="{{ $image }}">@endif
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <style>:root{--store-accent:{{ $store['theme']['accent'] }};--store-surface:{{ $store['theme']['surface'] }};}</style>
    <title>{{ $title }}</title>
    @viteReactRefresh
    @vite(['resources/js/home-delikates/main.jsx', 'resources/css/home-delikates.css'])
</head>
<body>
    <div id="home-delikates-root"
         data-base="{{ url('/denisnch1') }}"
         data-store="{{ json_encode($store, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
         data-category="{{ $category?->slug }}"
         data-product="{{ $product?->slug }}"></div>
    <noscript><main><h1>{{ $product?->name ?? $category?->name ?? $store['name'] }}</h1><p>{{ $description }}</p><p>Для оформлення замовлення потрібен JavaScript.</p></main></noscript>
</body>
</html>
