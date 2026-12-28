<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\HomeDelikates\Models\Attribute;
use App\Modules\HomeDelikates\Models\B2bInquiry;
use App\Modules\HomeDelikates\Models\CallbackRequest;
use App\Modules\HomeDelikates\Models\Category;
use App\Modules\HomeDelikates\Models\Order;
use App\Modules\HomeDelikates\Models\Product;
use App\Modules\HomeDelikates\Models\ProductImage;
use App\Modules\HomeDelikates\Models\ProductVariant;
use App\Modules\HomeDelikates\Models\SlugRedirect;
use App\Modules\HomeDelikates\Services\NotificationOutboxService;
use App\Modules\HomeDelikates\Services\OrderWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StorefrontController extends Controller
{
    public function __construct(
        private readonly NotificationOutboxService $notificationOutbox,
        private readonly OrderWorkflowService $orderWorkflow,
    ) {}

    public function index(): View
    {
        return $this->storefrontView();
    }

    public function category(string $slug): View|\Illuminate\Http\RedirectResponse
    {
        $category = Category::query()->where('slug', $slug)->where('is_active', true)->first();
        if ($category === null) {
            $redirect = SlugRedirect::query()->where('entity_type', 'category')->where('old_slug', $slug)->first();
            $category = $redirect === null ? null : Category::query()->whereKey($redirect->entity_id)->where('is_active', true)->first();
            abort_if($category === null, Response::HTTP_NOT_FOUND);

            return redirect()->route('home-delikates.categories.show', $category->slug, Response::HTTP_MOVED_PERMANENTLY);
        }

        return $this->storefrontView($category);
    }

    public function product(string $slug): View|\Illuminate\Http\RedirectResponse
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with(['category', 'images', 'variants' => fn ($query) => $query->where('is_active', true)])
            ->first();
        if ($product === null) {
            $redirect = SlugRedirect::query()->where('entity_type', 'product')->where('old_slug', $slug)->first();
            $product = $redirect === null ? null : Product::query()
                ->whereKey($redirect->entity_id)
                ->where('is_active', true)
                ->with(['category', 'images', 'variants' => fn ($query) => $query->where('is_active', true)])
                ->first();
            abort_if($product === null, Response::HTTP_NOT_FOUND);

            return redirect()->route('home-delikates.products.show', $product->slug, Response::HTTP_MOVED_PERMANENTLY);
        }

        return $this->storefrontView(null, $product);
    }

    public function sitemap(): Response
    {
        $urls = collect([route('home-delikates.storefront')])
            ->concat(Category::query()->where('is_active', true)->orderBy('id')->pluck('slug')->map(
                fn (string $slug): string => route('home-delikates.categories.show', $slug)
            ))
            ->concat(Product::query()->where('is_active', true)->orderBy('id')->pluck('slug')->map(
                fn (string $slug): string => route('home-delikates.products.show', $slug)
            ));

        return response(view('home-delikates.sitemap', ['urls' => $urls])->render(), Response::HTTP_OK, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots(): Response
    {
        $body = config('home-delikates.seo.indexing_enabled')
            ? "User-agent: *\nAllow: /denisnch1/\nDisallow: /denisnch1/admin\nDisallow: /denisnch1/api\nDisallow: /denisnch1/order\nSitemap: ".route('home-delikates.sitemap')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($body, Response::HTTP_OK, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function health(): JsonResponse
    {
        DB::select('select 1');

        return response()->json(['status' => 'ok']);
    }

    public function image(ProductImage $image): StreamedResponse
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');
        abort_unless($disk->exists($image->path), Response::HTTP_NOT_FOUND);

        return $disk->response($image->path, null, [
            'Cache-Control' => 'public, max-age=86400',
            'Content-Disposition' => 'inline',
        ]);
    }

    public function catalog(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:140'],
            'options' => ['nullable', 'array', 'max:30'],
            'options.*' => ['integer', 'exists:hd_attribute_options,id'],
            'sort' => ['nullable', Rule::in(['featured', 'price-asc', 'price-desc', 'name'])],
        ]);

        $query = Product::query()
            ->where('is_active', true)
            ->whereHas('variants', fn (Builder $builder) => $builder->where('is_active', true))
            ->with([
                'category:id,name,slug',
                'variants' => fn ($query) => $query->where('is_active', true),
                'images' => fn ($query) => $query
                    ->select(['id', 'product_id', 'path', 'alt_text', 'is_primary', 'sort_order'])
                    ->orderByDesc('is_primary')
                    ->orderBy('sort_order')
                    ->orderByDesc('id'),
                'attributeOptions:id,attribute_id,name,slug',
            ]);

        if (($validated['search'] ?? '') !== '') {
            $term = '%'.$validated['search'].'%';
            $query->where(static fn (Builder $builder) => $builder
                ->where('name', 'like', $term)
                ->orWhere('short_description', 'like', $term));
        }

        if (($validated['category'] ?? '') !== '') {
            $query->whereHas('category', fn (Builder $builder) => $builder->where('slug', $validated['category']));
        }

        foreach (array_unique($validated['options'] ?? []) as $optionId) {
            $query->whereHas('attributeOptions', fn (Builder $builder) => $builder->where('hd_attribute_options.id', $optionId));
        }

        match ($validated['sort'] ?? 'featured') {
            'price-asc' => $query->orderBy(
                ProductVariant::query()->selectRaw('CASE WHEN sold_by_weight = 1 THEN price_per_100g_minor ELSE retail_price_minor END')->whereColumn('hd_product_variants.product_id', 'hd_products.id')->where('is_active', true)->orderByRaw('CASE WHEN sold_by_weight = 1 THEN price_per_100g_minor ELSE retail_price_minor END')->limit(1)
            ),
            'price-desc' => $query->orderByDesc(
                ProductVariant::query()->selectRaw('CASE WHEN sold_by_weight = 1 THEN price_per_100g_minor ELSE retail_price_minor END')->whereColumn('hd_product_variants.product_id', 'hd_products.id')->where('is_active', true)->orderByRaw('CASE WHEN sold_by_weight = 1 THEN price_per_100g_minor ELSE retail_price_minor END')->limit(1)
            ),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name'),
        };

        $products = $query->get()->map(fn (Product $product): array => $this->productPayload($product));

        return response()->json([
            'brand' => config('home-delikates.store'),
            'features' => config('home-delikates.features'),
            'categories' => Category::query()->where('is_active', true)->whereHas('products.variants', fn (Builder $builder) => $builder->where('is_active', true))->withCount(['products' => fn ($query) => $query->where('is_active', true)->whereHas('variants', fn (Builder $builder) => $builder->where('is_active', true))])->orderBy('sort_order')->get(),
            'attributes' => Attribute::query()->where('is_filterable', true)->with('options')->orderBy('sort_order')->get(),
            'products' => $products,
        ]);
    }

    public function order(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:140'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:180'],
            'communication_channel' => ['required', Rule::in(['telegram', 'whatsapp', 'viber', 'sms', 'email'])],
            'communication_recipient' => ['required', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:140'],
            'warehouse' => ['required', 'string', 'max:240'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.variant_id' => ['required', 'integer', 'distinct', 'exists:hd_product_variants,id'],
            'items.*.desired_weight_grams' => ['nullable', 'integer', 'min:1', 'max:50000'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'idempotency_key' => ['required', 'uuid'],
            'delivery_method' => ['nullable', Rule::in(['nova_poshta_warehouse', 'nova_poshta_courier'])],
            'payment_method' => ['nullable', Rule::in(['cod', 'manual_payment_link'])],
        ]);

        if ($validated['communication_channel'] === 'email' && filter_var($validated['communication_recipient'], FILTER_VALIDATE_EMAIL) === false) {
            abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'Для email-сповіщень укажіть коректну email-адресу.');
        }

        /** @var list<array{variant_id: int, desired_weight_grams?: int, quantity?: int}> $items */
        $items = $validated['items'];

        $order = $this->orderWorkflow->create([
            'public_id' => (string) Str::uuid(),
            'idempotency_key' => $validated['idempotency_key'],
            'customer_name' => $validated['customer_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'communication_channel' => $validated['communication_channel'],
            'communication_recipient' => $validated['communication_recipient'],
            'communication_fallback' => $validated['communication_channel'] === 'sms' ? null : 'sms',
            'city' => $validated['city'],
            'warehouse' => $validated['warehouse'],
            'delivery_method' => $validated['delivery_method'] ?? 'nova_poshta_warehouse',
            'payment_method' => $validated['payment_method'] ?? 'cod',
            'comment' => $validated['comment'] ?? null,
        ], $items);

        return response()->json([
            'message' => 'Замовлення прийнято. Менеджер зв’яжеться з вами для підтвердження.',
            'order' => [
                'public_id' => $order->public_id,
                'total_minor' => $order->estimated_total_minor,
                'status_url' => route('home-delikates.orders.status', $order->public_id),
            ],
        ], Response::HTTP_CREATED);
    }

    public function b2b(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company' => ['required', 'string', 'max:180'],
            'contact_name' => ['required', 'string', 'max:140'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:180'],
            'city' => ['required', 'string', 'max:140'],
            'estimated_volume' => ['nullable', 'string', 'max:140'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        B2bInquiry::query()->create($validated);

        return response()->json(['message' => 'Дякуємо! Менеджер зв’яжеться з вами щодо співпраці.'], Response::HTTP_CREATED);
    }

    public function orderStatus(string $publicId): View
    {
        $order = Order::query()->where('public_id', $publicId)->with('items')->firstOrFail();

        return view('home-delikates.order-status', compact('order'));
    }

    public function legal(string $document): View
    {
        $documents = [
            'contacts' => [
                'title' => 'Контакти',
                'sections' => [
                    ['Як зв’язатися', 'Телефон: +38 050 138 70. Графік консультацій: понеділок–п’ятниця, 11:00–16:00.'],
                    ['Замовлення', 'Після оформлення менеджер зв’яжеться обраним каналом і підтвердить наявність, фактичну вагу, остаточну суму та умови відправлення.'],
                ],
            ],
            'privacy' => [
                'title' => 'Політика конфіденційності',
                'sections' => [
                    ['Які дані потрібні', 'Для обробки замовлення зберігаються ім’я, телефон, за потреби email, обраний канал зв’язку, місто, відділення доставки та склад замовлення.'],
                    ['Навіщо вони використовуються', 'Дані використовуються лише для підтвердження, комплектації, оплати, доставки та вирішення звернень щодо замовлення.'],
                    ['Важливо', 'Строки зберігання, юридична особа-контролер і порядок відкликання згоди мають бути затверджені власником до публічного запуску.'],
                ],
            ],
            'delivery-payment' => [
                'title' => 'Доставка та оплата',
                'sections' => [
                    ['Доставка', 'Перший MVP використовує ручне оформлення доставки Новою поштою. Менеджер перевіряє відділення та додає номер ТТН після відправлення.'],
                    ['Оплата', 'Доступні післяплата або ручне платіжне посилання. Онлайн-оплата на сайті не списується, доки не підключено та не перевірено платіжного провайдера.'],
                    ['Ваговий товар', 'Сума в кошику орієнтовна. Після зважування менеджер фіксує фактичну вагу та остаточну суму. Відхилення понад ±20% потребує погодження або іншого зафіксованого рішення.'],
                ],
            ],
            'returns' => [
                'title' => 'Повернення та звернення',
                'sections' => [
                    ['Звернення', 'Якщо з товаром або доставкою виникла проблема, зв’яжіться з менеджером і збережіть упаковку, ТТН та фото стану посилки.'],
                    ['Рішення', 'Менеджер реєструє звернення та погоджує доступний варіант: уточнення, заміну, повторну доставку або повернення коштів згідно із законодавством і затвердженою політикою продавця.'],
                    ['Важливо', 'Остаточні строки, винятки для харчових продуктів і реквізити продавця має затвердити власник або юрист до публічного запуску.'],
                ],
            ],
            'offer' => [
                'title' => 'Публічна оферта',
                'sections' => [
                    ['Статус документа', 'Це технічна сторінка прототипу, а не чинна публічна оферта.'],
                    ['Перед запуском', 'Власник або юрист має додати реквізити продавця, порядок укладення договору, умови оплати й доставки, відповідальність сторін, повернення та обробку персональних даних.'],
                ],
            ],
        ];

        abort_unless(isset($documents[$document]), Response::HTTP_NOT_FOUND);

        return view('home-delikates.legal', ['document' => $documents[$document]]);
    }

    public function callbackRequest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'wants_call' => ['required', 'boolean'],
            'callback_phone' => ['nullable', 'string', 'max:40', Rule::requiredIf($request->boolean('wants_call'))],
            'communication_channel' => ['required', Rule::in(['telegram', 'whatsapp', 'viber', 'sms', 'email'])],
            'communication_recipient' => ['required', 'string', 'max:180'],
        ]);

        if ($validated['communication_channel'] === 'email' && filter_var($validated['communication_recipient'], FILTER_VALIDATE_EMAIL) === false) {
            abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'Для зв’язку email укажіть коректну email-адресу.');
        }

        $callback = DB::transaction(function () use ($validated): CallbackRequest {
            $callback = CallbackRequest::query()->create([
                ...$validated,
                'public_id' => (string) Str::uuid(),
            ]);
            $this->notificationOutbox->callbackCreated($callback);

            return $callback;
        });

        return response()->json([
            'message' => $callback->wants_call
                ? 'Дякуємо! Ми передзвонимо вам.'
                : 'Дякуємо! Ми зв’яжемося з вами обраним способом.',
            'request' => ['public_id' => $callback->public_id],
        ], Response::HTTP_CREATED);
    }

    /** @return array<string, mixed> */
    private function productPayload(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'short_description' => $product->short_description,
            'description' => $product->description,
            'composition' => $product->composition,
            'storage_conditions' => $product->storage_conditions,
            'shelf_life' => $product->shelf_life,
            'visual_tone' => $product->visual_tone,
            'is_featured' => $product->is_featured,
            'category' => $product->category,
            'variants' => $product->variants->map(fn (ProductVariant $variant) => [
                ...$variant->toArray(),
                'available_grams' => $variant->available_grams,
                'available_quantity' => $variant->available_quantity,
                'commerce' => [
                    'sale_mode' => $variant->sold_by_weight ? 'measured' : 'fixed',
                    'unit' => $variant->sold_by_weight ? 'g' : 'piece',
                    'price_basis_quantity' => $variant->sold_by_weight ? 100 : 1,
                    'price_minor' => $variant->sold_by_weight ? $variant->price_per_100g_minor : $variant->retail_price_minor,
                    'minimum_quantity' => $variant->sold_by_weight ? $variant->minimum_order_grams : 1,
                    'quantity_step' => $variant->sold_by_weight ? $variant->weight_step_grams : 1,
                    'available_quantity' => $variant->sold_by_weight ? $variant->available_grams : $variant->available_quantity,
                ],
            ]),
            'images' => $product->images->map(fn ($image) => [
                'id' => $image->id,
                'url' => route('home-delikates.product-images.show', $image),
                'alt_text' => $image->alt_text ?: $product->name,
            ]),
            'options' => $product->attributeOptions,
        ];
    }

    private function storefrontView(?Category $category = null, ?Product $product = null): View
    {
        /** @var array<string, mixed> $store */
        $store = config('home-delikates.store');
        $title = (string) config('home-delikates.seo.title');
        $description = (string) config('home-delikates.seo.description');
        $canonical = route('home-delikates.storefront');
        $image = ($store['social_image'] ?? null) ?: asset('images/home-delikates-logo.png');
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $store['name'],
            'url' => $canonical,
            'telephone' => $store['phone'],
        ];

        if ($category !== null) {
            $title = $category->meta_title ?: $category->name.' — '.$store['name'];
            $description = $category->meta_description ?: 'Категорія «'.$category->name.'» в інтернет-магазині '.$store['name'].'.';
            $canonical = route('home-delikates.categories.show', $category->slug);
        }

        if ($product !== null) {
            $title = $product->meta_title ?: $product->name.' — '.$store['name'];
            $description = $product->meta_description ?: ($product->short_description ?: $description);
            $canonical = route('home-delikates.products.show', $product->slug);
            $primaryImage = $product->images->sortByDesc('is_primary')->first();
            $image = $primaryImage === null ? $image : route('home-delikates.product-images.show', $primaryImage);
            $variant = $product->variants->first();
            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product->name,
                'description' => $description,
                'image' => [$image],
                'sku' => $variant?->sku,
                'offers' => $variant === null ? null : [
                    '@type' => 'Offer',
                    'priceCurrency' => $store['currency'],
                    'price' => number_format(((int) ($variant->price_per_100g_minor ?? $variant->retail_price_minor)) / 100, 2, '.', ''),
                    'availability' => 'https://schema.org/InStock',
                    'url' => $canonical,
                ],
            ];
        }

        return view('home-delikates.storefront', compact(
            'store', 'title', 'description', 'canonical', 'image', 'schema', 'category', 'product'
        ));
    }
}
