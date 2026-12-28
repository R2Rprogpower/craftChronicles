<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
    <title>Статус замовлення — Домашні делікатеси</title>
    <style>body{margin:0;background:#f7f2e9;color:#261b16;font-family:Inter,system-ui,sans-serif}.wrap{width:min(780px,calc(100% - 28px));margin:40px auto}.card{background:#fff;border:1px solid #dfd4c3;border-radius:18px;padding:clamp(18px,5vw,38px);box-shadow:0 10px 30px #321b1114}h1,h2{font-family:Georgia,serif}.pill{display:inline-block;padding:7px 12px;border-radius:999px;background:#f7e5bd}.row{display:flex;justify-content:space-between;gap:16px;padding:13px 0;border-bottom:1px solid #eee5d8}.total{text-align:right;font-size:1.2rem;margin-top:24px}.muted{color:#806f67}a{color:#6e231f}</style>
</head>
<body><main class="wrap"><div class="card">
    <a href="{{ route('home-delikates.storefront') }}">← До магазину</a>
    <h1>Замовлення {{ substr($order->public_id,0,8) }}</h1>
    <p><span class="pill">{{ $order->status }}</span> · комплектація: {{ $order->fulfillment_status }}</p>
    <p class="muted">Ця сторінка не показує контактні дані. Збережіть повне посилання: воно є ключем доступу до статусу.</p>
    @if($order->payment_status === 'pending' && $order->payment_link)<p><a href="{{ $order->payment_link }}" rel="noopener noreferrer">Перейти до оплати точної суми →</a></p>@endif
    @if($order->tracking_number)<p>ТТН: <strong>{{ $order->tracking_number }}</strong></p>@endif
    <h2>Склад</h2>
    @foreach($order->items as $item)<div class="row"><span><strong>{{ $item->product_name }}</strong><br><small>@if($item->desired_weight_grams === null){{ $item->quantity }} шт.@else бажано {{ $item->desired_weight_grams }} г{{ $item->actual_weight_grams !== null ? ', фактично '.$item->actual_weight_grams.' г' : '' }}@endif</small></span><strong>{{ number_format(($item->final_line_total_minor ?? $item->estimated_line_total_minor)/100,2,',',' ') }} ₴</strong></div>@endforeach
    <div class="total"><span>{{ $order->final_total_minor === null ? 'Орієнтовно' : 'Точний підсумок' }}</span><br><strong>{{ number_format(($order->final_total_minor ?? $order->estimated_total_minor)/100,2,',',' ') }} ₴</strong></div>
</div></main></body></html>
