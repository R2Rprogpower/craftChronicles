<div class="stats">
    <div class="stat"><b>{{ $stats['products'] }}</b>товарів</div><div class="stat"><b>{{ $stats['categories'] }}</b>категорій</div><div class="stat"><b>{{ $stats['orders'] }}</b>замовлень</div><div class="stat"><b>{{ $stats['callbacks'] }}</b>нових звернень</div><div class="stat"><b>{{ $stats['pendingNotifications'] }}</b>сповіщень у черзі</div>
</div>
<section class="panel"><div class="panel-header"><h2>Останні замовлення</h2><a class="button" href="{{ route('home-delikates.admin.orders.index') }}">Усі замовлення</a></div><div class="table-wrap"><table><thead><tr><th>№</th><th>Клієнт</th><th>Сума</th><th>Статус</th></tr></thead><tbody>
@forelse($orders as $order)<tr><td><a href="{{ route('home-delikates.admin.orders.show',$order) }}"><strong>{{ substr($order->public_id,0,8) }}</strong></a></td><td>{{ $order->customer_name }}<br><small>{{ $order->phone }}</small></td><td>{{ number_format($order->subtotal_minor/100,2,',',' ') }} ₴</td><td><span class="pill">{{ $order->status }}</span></td></tr>@empty<tr><td colspan="4">Замовлень поки немає.</td></tr>@endforelse
</tbody></table></div></section>
<section class="panel"><div class="panel-header"><h2>Останні події сповіщень</h2><a class="button secondary" href="{{ route('home-delikates.admin.notifications.index') }}">Відкрити журнал</a></div><div class="table-wrap"><table><thead><tr><th>Подія</th><th>Канал</th><th>Аудиторія</th><th>Статус</th></tr></thead><tbody>
@forelse($notifications as $notification)<tr><td>{{ $notification->event_type }}</td><td>{{ $notification->channel }}</td><td>{{ $notification->audience }}</td><td><span class="pill warn">{{ $notification->status }}</span></td></tr>@empty<tr><td colspan="4">Подій поки немає.</td></tr>@endforelse
</tbody></table></div></section>
