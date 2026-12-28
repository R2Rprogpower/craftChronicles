@php
    $editing = $product !== null;
    $variants = $editing ? $product->variants : collect([(object)['label'=>'Ваговий товар','sku'=>'','weight_grams'=>500,'retail_price_minor'=>0,'price_per_100g_minor'=>0,'wholesale_price_minor'=>null,'stock_quantity'=>null,'stock_grams'=>null,'reserved_grams'=>0,'sold_by_weight'=>true]]);
    $selectedOptions = $editing ? $product->attributeOptions->pluck('id')->all() : [];
@endphp
<form id="{{ $formId }}" method="post" enctype="multipart/form-data" action="{{ $editing ? route('home-delikates.admin.products.update', $product) : route('home-delikates.admin.products.store') }}" class="product-form">
    @csrf @if($editing) @method('PATCH') @endif
    <div class="grid three">
        <label>Назва<input name="name" value="{{ $product?->name }}" required></label>
        <label>Slug<input name="slug" value="{{ $product?->slug }}" placeholder="автоматично"></label>
        <label>Базовий SKU<input name="sku_base" value="{{ $product?->sku_base }}"></label>
        <label>Категорія<select name="category_id" required><option value="">Оберіть</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected($product?->category_id === $category->id)>{{ $category->name }}</option>@endforeach</select></label>
        <label>Візуальний тон<select name="visual_tone">@foreach(['smoke','ember','ruby','pepper','forest','honey','sage','clay','copper','night','gold','plum'] as $tone)<option value="{{ $tone }}" @selected(($product?->visual_tone ?? 'smoke') === $tone)>{{ $tone }}</option>@endforeach</select></label>
        <label>Порядок<input type="number" name="sort_order" min="0" value="{{ $product?->sort_order ?? 0 }}"></label>
        <label>Короткий опис<textarea name="short_description">{{ $product?->short_description }}</textarea></label>
        <label>Повний опис<textarea name="description">{{ $product?->description }}</textarea></label>
        <label>SEO title<input name="meta_title" maxlength="180" value="{{ $product?->meta_title }}" placeholder="За замовчуванням — назва товару"></label>
        <label>SEO description<textarea name="meta_description" maxlength="320" placeholder="За замовчуванням — короткий опис">{{ $product?->meta_description }}</textarea></label>
        <label>Склад<textarea name="composition">{{ $product?->composition }}</textarea></label>
        <label>Зберігання<input name="storage_conditions" value="{{ $product?->storage_conditions }}"></label>
        <label>Термін придатності<input name="shelf_life" value="{{ $product?->shelf_life }}"></label>
        <label>Фото
            @if($editing && $product->images->isNotEmpty())
                <img src="{{ route('home-delikates.product-images.show', $product->images->sortByDesc('is_primary')->first()) }}" alt="{{ $product->images->sortByDesc('is_primary')->first()->alt_text ?: $product->name }}" style="width:100%;max-height:180px;object-fit:cover;border-radius:10px">
                <small>Нове фото замінить основне.</small>
            @endif
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
            <input name="image_alt" placeholder="Alt-текст">
        </label>
    </div>
    <div class="option-groups">@foreach($attributes as $attribute)<div class="option-group"><strong>{{ $attribute->name }}</strong>@foreach($attribute->options as $option)<label><input type="checkbox" name="attribute_options[]" value="{{ $option->id }}" @checked(in_array($option->id, $selectedOptions, true))> {{ $option->name }}</label>@endforeach</div>@endforeach</div>
    <h3>Варіанти товару</h3>
    <div class="variant-list">@foreach($variants as $variant)<div class="variant-row">
        <label>Назва<input name="variant_label[]" value="{{ $variant->label }}" required></label><label>SKU<input name="variant_sku[]" value="{{ $variant->sku }}" required></label>
        <label>Режим продажу<select name="variant_sale_mode[]"><option value="measured" @selected($variant->sold_by_weight)>На вагу</option><option value="fixed" @selected(! $variant->sold_by_weight)>Штучно / упаковка</option></select></label>
        <label>Базова вага, г<input type="number" name="variant_weight[]" value="{{ $variant->weight_grams }}" min="1"></label><label>Ціна базової ваги, ₴<input type="number" name="variant_price[]" value="{{ number_format($variant->retail_price_minor / 100, 2, '.', '') }}" step="0.01" min="0" required></label>
        <label>Ціна за 100 г, ₴<input type="number" name="variant_price_per_100g[]" value="{{ $variant->price_per_100g_minor === null ? '' : number_format($variant->price_per_100g_minor / 100, 2, '.', '') }}" step="0.01" min="0.01"></label><label>Залишок, г<input type="number" name="variant_stock_grams[]" value="{{ $variant->stock_grams }}" min="0"></label>
        <label>Залишок, шт.<input type="number" name="variant_stock[]" value="{{ $variant->stock_quantity }}" min="0"></label><input type="hidden" name="variant_wholesale_price[]" value="{{ $variant->wholesale_price_minor === null ? '' : number_format($variant->wholesale_price_minor / 100, 2, '.', '') }}">
        <button type="button" class="danger" data-remove-variant>×</button>
    </div>@endforeach</div>
    <div class="grid three"><button type="button" class="secondary" data-add-variant="{{ $formId }}">＋ Ще варіант</button><label class="check"><input type="checkbox" name="is_featured" value="1" @checked($product?->is_featured)> Рекомендований</label><label class="check"><input type="checkbox" name="is_active" value="1" @checked($product?->is_active ?? true)> Опублікований</label></div>
    <button style="margin-top:14px">{{ $editing ? 'Зберегти товар' : 'Створити товар' }}</button>
</form>
@if($editing)<form method="post" action="{{ route('home-delikates.admin.products.destroy', $product) }}" onsubmit="return confirm('Архівувати товар? Історія замовлень збережеться.')" style="padding:0 18px 18px">@csrf @method('DELETE')<button class="danger">Архівувати товар</button></form>@endif
