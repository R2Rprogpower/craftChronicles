<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Адміністрування — Вкусный узелёк</title>
    <style>
        :root { color-scheme: light; --ink:#261b16; --wine:#6e231f; --cream:#faf5eb; --line:#dfd4c3; --green:#496b44; }
        * { box-sizing:border-box; } body { margin:0; font-family:Inter,system-ui,sans-serif; color:var(--ink); background:#f4eee3; }
        a { color:inherit; } header { position:sticky; top:0; z-index:5; display:flex; justify-content:space-between; align-items:center; gap:16px; padding:16px 4vw; color:white; background:#2a1915; box-shadow:0 8px 24px #261b1622; }
        header strong { font-family:Georgia,serif; font-size:1.35rem; } header nav { display:flex; gap:12px; align-items:center; } header nav form { margin:0; } header a,header nav button { width:auto; text-decoration:none; padding:9px 13px; border:1px solid #ffffff44; border-radius:999px; color:white; background:transparent; }
        main { width:min(1460px,94vw); margin:28px auto 80px; } .flash { padding:14px 18px; margin-bottom:18px; background:#dfeeda; border:1px solid #a9c7a3; border-radius:14px; }
        .errors { padding:16px 20px; margin-bottom:18px; background:#f8d9d5; border:1px solid #d99b93; border-radius:14px; }
        .stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:24px; } .stat { padding:20px; background:white; border-radius:16px; box-shadow:0 5px 18px #321b1110; }
        .stat b { display:block; font-size:1.8rem; color:var(--wine); } section { margin:24px 0; padding:22px; background:white; border-radius:20px; box-shadow:0 8px 30px #321b1110; }
        h1,h2,h3 { font-family:Georgia,serif; } h2 { margin-top:0; } .grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; } .grid.three { grid-template-columns:repeat(3,minmax(0,1fr)); }
        label { display:grid; gap:6px; font-size:.86rem; font-weight:700; } input,select,textarea,button { width:100%; font:inherit; } input,select,textarea { padding:10px 12px; border:1px solid var(--line); border-radius:10px; background:white; } textarea { min-height:84px; resize:vertical; }
        button { padding:11px 15px; border:0; border-radius:10px; font-weight:800; cursor:pointer; background:var(--wine); color:white; } button.secondary { background:#735f55; } button.danger { background:#a33a32; }
        .check { display:flex; align-items:center; gap:8px; padding:10px 0; } .check input { width:auto; } .actions { display:flex; gap:8px; align-items:end; }
        .category-row,.order-row,.inquiry-row { display:grid; grid-template-columns:2fr 1.4fr .7fr .7fr auto; gap:10px; align-items:end; padding:12px 0; border-top:1px solid #eee5d8; }
        details.product { margin:12px 0; border:1px solid var(--line); border-radius:14px; overflow:hidden; } details.product > summary { display:flex; justify-content:space-between; gap:12px; padding:16px; cursor:pointer; font-weight:800; background:#fbf7ef; }
        .product-form { padding:18px; } .variant-list { display:grid; gap:8px; margin:12px 0; } .variant-row { display:grid; grid-template-columns:1.5fr 1.2fr .8fr .8fr .8fr .7fr auto; gap:8px; align-items:end; padding:10px; background:#f8f4ec; border-radius:12px; }
        .option-groups { display:flex; flex-wrap:wrap; gap:14px; padding:12px 0; } .option-group { min-width:180px; padding:12px; background:#faf7f1; border-radius:12px; } .option-group strong { display:block; margin-bottom:7px; }
        .option-group label { display:flex; font-weight:500; } .option-group input { width:auto; } .table-wrap { overflow:auto; } table { width:100%; border-collapse:collapse; min-width:820px; } th,td { padding:11px; text-align:left; border-bottom:1px solid #eee5d8; vertical-align:top; } th { font-size:.75rem; text-transform:uppercase; color:#76645c; }
        .pill { display:inline-block; padding:4px 9px; border-radius:999px; background:#eee5d8; font-size:.75rem; } .muted { color:#806f67; } .inline { display:flex; gap:8px; align-items:center; } .inline select,.inline button { width:auto; }
        @media (max-width:900px) { .stats,.grid,.grid.three { grid-template-columns:1fr 1fr; } .category-row { grid-template-columns:1fr 1fr; } .variant-row { grid-template-columns:1fr 1fr; } header { position:static; } }
        @media (max-width:580px) { main { width:94vw; } .stats,.grid,.grid.three,.category-row,.variant-row { grid-template-columns:1fr; } section { padding:15px; } header { align-items:flex-start; flex-direction:column; } }
    </style>
</head>
<body>
<header>
    <strong>Вкусный узелёк · адміністрування</strong>
    <nav><a href="{{ route('home-delikates.storefront') }}">Відкрити магазин</a><form method="post" action="{{ route('home-delikates.admin.logout') }}">@csrf<button type="submit">Вийти</button></form></nav>
</header>
<main>
    @if (session('success')) <div class="flash">{{ session('success') }}</div> @endif
    @if ($errors->any()) <div class="errors"><strong>Перевірте форму:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif

    <div class="stats">
        <div class="stat"><b>{{ $products->count() }}</b>товарів</div>
        <div class="stat"><b>{{ $categories->count() }}</b>категорій</div>
        <div class="stat"><b>{{ $orders->count() }}</b>останніх замовлень</div>
        <div class="stat"><b>{{ $inquiries->where('status', 'new')->count() }}</b>нових B2B-заявок</div>
    </div>

    <section id="categories">
        <h2>Категорії</h2>
        <form method="post" action="{{ route('home-delikates.admin.categories.store') }}" class="grid three">
            @csrf
            <label>Назва<input name="name" required></label><label>Slug<input name="slug" placeholder="створиться автоматично"></label>
            <label>Батьківська категорія<select name="parent_id"><option value="">Немає</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></label>
            <label>Порядок<input type="number" name="sort_order" value="0" min="0"></label><label class="check"><input type="checkbox" name="is_active" value="1" checked> Опублікована</label><button>Додати категорію</button>
        </form>
        @foreach($categories as $category)
            <form method="post" action="{{ route('home-delikates.admin.categories.update', $category) }}" class="category-row">
                @csrf @method('PATCH')
                <label>Назва<input name="name" value="{{ $category->name }}" required></label><label>Slug<input name="slug" value="{{ $category->slug }}" required></label>
                <label>Порядок<input type="number" name="sort_order" value="{{ $category->sort_order }}" min="0"></label><label class="check"><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Активна</label>
                <div class="actions"><button>Зберегти</button></div>
            </form>
        @endforeach
    </section>

    <section id="attributes">
        <h2>Атрибути та фільтри</h2>
        <form method="post" action="{{ route('home-delikates.admin.attributes.store') }}" class="grid">
            @csrf
            <label>Назва атрибута<input name="name" placeholder="Тип м’яса" required></label><label>Slug<input name="slug" placeholder="meat"></label>
            <label>Значення через кому або з нового рядка<textarea name="options" placeholder="Свинина, Яловичина, Курятина" required></textarea></label>
            <div><label class="check"><input type="checkbox" name="is_filterable" value="1" checked> Показувати у фільтрах</label><button>Створити атрибут</button></div>
        </form>
        <div class="option-groups">
            @foreach($attributes as $attribute)
                <div class="option-group"><strong>{{ $attribute->name }}</strong><span class="muted">{{ $attribute->options->pluck('name')->join(', ') }}</span>
                    <form method="post" action="{{ route('home-delikates.admin.attributes.destroy', $attribute) }}" onsubmit="return confirm('Видалити атрибут і його значення?')">@csrf @method('DELETE')<button class="danger" style="margin-top:10px">Видалити</button></form>
                </div>
            @endforeach
        </div>
    </section>

    <section id="products">
        <h2>Новий товар</h2>
        @include('home-delikates.partials.product-form', ['product' => null, 'formId' => 'new-product'])
        <h2 style="margin-top:32px">Каталог</h2>
        @foreach($products as $product)
            <details class="product"><summary><span>{{ $product->name }} <span class="pill">{{ $product->category?->name }}</span></span><span>{{ $product->is_active ? 'Опубліковано' : 'Приховано' }}</span></summary>
                @include('home-delikates.partials.product-form', ['product' => $product, 'formId' => 'product-'.$product->id])
            </details>
        @endforeach
    </section>

    <section id="orders"><h2>Замовлення</h2><div class="table-wrap"><table><thead><tr><th>№</th><th>Клієнт</th><th>Склад</th><th>Доставка</th><th>Сума</th><th>Статус</th></tr></thead><tbody>
        @forelse($orders as $order)<tr><td><strong>{{ substr($order->public_id, 0, 8) }}</strong><br><small>{{ $order->created_at->format('d.m.Y H:i') }}</small></td><td>{{ $order->customer_name }}<br><a href="tel:{{ $order->phone }}">{{ $order->phone }}</a></td><td>@foreach($order->items as $item)<div>{{ $item->product_name }} · {{ $item->variant_label }} × {{ $item->quantity }}</div>@endforeach</td><td>{{ $order->city }}<br>{{ $order->warehouse }}</td><td><strong>{{ number_format($order->subtotal_minor / 100, 2, ',', ' ') }} ₴</strong></td><td><form method="post" action="{{ route('home-delikates.admin.orders.update', $order) }}">@csrf @method('PATCH')<select name="status">@foreach(['awaiting_confirmation'=>'Очікує','confirmed'=>'Підтверджено','preparing'=>'Готується','ready_to_ship'=>'До відправки','shipped'=>'Відправлено','completed'=>'Виконано','cancelled'=>'Скасовано'] as $value=>$label)<option value="{{ $value }}" @selected($order->status===$value)>{{ $label }}</option>@endforeach</select><select name="payment_status">@foreach(['not_required'=>'Без оплати','pending'=>'Очікує оплати','paid'=>'Сплачено','failed'=>'Помилка','refunded'=>'Повернено'] as $value=>$label)<option value="{{ $value }}" @selected($order->payment_status===$value)>{{ $label }}</option>@endforeach</select><button>Зберегти</button></form></td></tr>
        @empty<tr><td colspan="6">Замовлень поки немає.</td></tr>@endforelse
    </tbody></table></div></section>

    <section id="b2b"><h2>B2B-заявки</h2><div class="table-wrap"><table><thead><tr><th>Компанія</th><th>Контакт</th><th>Місто / обсяг</th><th>Коментар</th><th>Статус</th></tr></thead><tbody>
        @forelse($inquiries as $inquiry)<tr><td><strong>{{ $inquiry->company }}</strong><br><small>{{ $inquiry->created_at->format('d.m.Y H:i') }}</small></td><td>{{ $inquiry->contact_name }}<br>{{ $inquiry->phone }}<br>{{ $inquiry->email }}</td><td>{{ $inquiry->city }}<br>{{ $inquiry->estimated_volume }}</td><td>{{ $inquiry->comment }}</td><td><form method="post" action="{{ route('home-delikates.admin.inquiries.update', $inquiry) }}">@csrf @method('PATCH')<select name="status">@foreach(['new'=>'Нова','contacted'=>'Зв’язалися','qualified'=>'У роботі','closed'=>'Закрито'] as $value=>$label)<option value="{{ $value }}" @selected($inquiry->status===$value)>{{ $label }}</option>@endforeach</select><button>Зберегти</button></form></td></tr>
        @empty<tr><td colspan="5">Заявок поки немає.</td></tr>@endforelse
    </tbody></table></div></section>
</main>
<script>
document.addEventListener('click', (event) => {
    const add = event.target.closest('[data-add-variant]');
    if (add) {
        const list = document.querySelector(`#${add.dataset.addVariant} .variant-list`);
        const row = list.querySelector('.variant-row').cloneNode(true);
        row.querySelectorAll('input').forEach((input) => input.value = input.name.includes('variant_weight') || input.name.includes('variant_stock') ? '' : '');
        list.append(row);
    }
    const remove = event.target.closest('[data-remove-variant]');
    if (remove && remove.closest('.variant-list').querySelectorAll('.variant-row').length > 1) remove.closest('.variant-row').remove();
});
</script>
</body></html>
