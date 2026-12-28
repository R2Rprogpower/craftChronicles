<section class="panel">
    <div class="panel-header"><h2>Вагові залишки</h2><span class="muted">Доступно = залишок − резерв</span></div>
    <div class="table-wrap"><table><thead><tr><th>Товар</th><th>SKU</th><th>Залишок</th><th>Резерв</th><th>Доступно</th><th>Коригування</th></tr></thead><tbody>
    @foreach($variants as $variant)<tr>
        <td><strong>{{ $variant->product->name }}</strong></td><td>{{ $variant->sku }}</td>
        <td>{{ number_format((int)$variant->stock_grams,0,',',' ') }} г</td><td>{{ number_format($variant->reserved_grams,0,',',' ') }} г</td>
        <td><span class="pill {{ $variant->available_grams > 0 ? 'ok' : 'warn' }}">{{ number_format((int)$variant->available_grams,0,',',' ') }} г</span></td>
        <td><form method="post" action="{{ route('home-delikates.admin.inventory.update',$variant) }}" class="inline">@csrf @method('PATCH')<input type="number" name="stock_grams" min="{{ $variant->reserved_grams }}" value="{{ $variant->stock_grams }}" required style="width:120px"><input name="reason" placeholder="Причина" required style="min-width:180px"><button>Зберегти</button></form></td>
    </tr>@endforeach
    </tbody></table></div>
</section>
<section class="panel"><h2>Останні рухи</h2><div class="table-wrap"><table><thead><tr><th>Час</th><th>Товар</th><th>Тип</th><th>Склад</th><th>Резерв</th><th>Причина / автор</th></tr></thead><tbody>
@forelse($movements as $movement)<tr><td>{{ $movement->created_at->format('d.m.Y H:i') }}</td><td>{{ $movement->variant?->product?->name }}<br><small>{{ $movement->variant?->sku }}</small></td><td>{{ $movement->type }}</td><td>{{ $movement->stock_delta_grams > 0 ? '+' : '' }}{{ $movement->stock_delta_grams }} г</td><td>{{ $movement->reserved_delta_grams > 0 ? '+' : '' }}{{ $movement->reserved_delta_grams }} г</td><td>{{ $movement->reason }}<br><small>{{ $movement->actor }}</small></td></tr>@empty<tr><td colspan="6">Рухів ще немає.</td></tr>@endforelse
</tbody></table></div></section>
