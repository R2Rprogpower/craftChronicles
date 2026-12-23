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
use App\Modules\HomeDelikates\Services\NotificationOutboxService;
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
    public function __construct(private readonly NotificationOutboxService $notificationOutbox) {}

    public function index(): View
    {
        return view('home-delikates.storefront');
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
                ProductVariant::query()->select('retail_price_minor')->whereColumn('hd_product_variants.product_id', 'hd_products.id')->orderBy('retail_price_minor')->limit(1)
            ),
            'price-desc' => $query->orderByDesc(
                ProductVariant::query()->select('retail_price_minor')->whereColumn('hd_product_variants.product_id', 'hd_products.id')->orderBy('retail_price_minor')->limit(1)
            ),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name'),
        };

        $products = $query->get()->map(fn (Product $product): array => $this->productPayload($product));

        return response()->json([
            'brand' => [
                'name' => 'Вкусный узелёк',
                'tagline' => 'Крафтові ковбаси та копченості від виробника',
                'about' => '«Домашні Делікатеси» — офіційний магазин виробника натуральних ковбас та копченостей. Працюємо з 2007 року та бережемо справжній домашній смак.',
            ],
            'categories' => Category::query()->where('is_active', true)->withCount(['products' => fn ($query) => $query->where('is_active', true)])->orderBy('sort_order')->get(),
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
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        if ($validated['communication_channel'] === 'email' && filter_var($validated['communication_recipient'], FILTER_VALIDATE_EMAIL) === false) {
            abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'Для email-сповіщень укажіть коректну email-адресу.');
        }

        /** @var list<array{variant_id: int, quantity: int}> $items */
        $items = $validated['items'];

        $variants = ProductVariant::query()
            ->with('product:id,name,is_active,deleted_at')
            ->whereIn('id', array_column($items, 'variant_id'))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        abort_if($variants->count() !== count($items), Response::HTTP_UNPROCESSABLE_ENTITY, 'Один із товарів уже недоступний.');

        $order = DB::transaction(function () use ($validated, $variants, $items): Order {
            $subtotal = 0;
            foreach ($items as $item) {
                $subtotal += $variants[$item['variant_id']]->retail_price_minor * $item['quantity'];
            }

            $order = Order::query()->create([
                'public_id' => (string) Str::uuid(),
                'customer_name' => $validated['customer_name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'communication_channel' => $validated['communication_channel'],
                'communication_recipient' => $validated['communication_recipient'],
                'communication_fallback' => $validated['communication_channel'] === 'sms' ? null : 'sms',
                'city' => $validated['city'],
                'warehouse' => $validated['warehouse'],
                'comment' => $validated['comment'] ?? null,
                'subtotal_minor' => $subtotal,
            ]);

            foreach ($items as $item) {
                $variant = $variants[$item['variant_id']];
                $order->items()->create([
                    'variant_id' => $variant->id,
                    'sku' => $variant->sku,
                    'product_name' => $variant->product->name,
                    'variant_label' => $variant->label,
                    'unit_price_minor' => $variant->retail_price_minor,
                    'quantity' => $item['quantity'],
                    'line_total_minor' => $variant->retail_price_minor * $item['quantity'],
                ]);
            }

            $this->notificationOutbox->orderCreated($order);

            return $order;
        });

        return response()->json([
            'message' => 'Замовлення прийнято. Менеджер зв’яжеться з вами для підтвердження.',
            'order' => ['public_id' => $order->public_id, 'total_minor' => $order->subtotal_minor],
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
            'variants' => $product->variants,
            'images' => $product->images->map(fn ($image) => [
                'id' => $image->id,
                'url' => route('home-delikates.product-images.show', $image),
                'alt_text' => $image->alt_text ?: $product->name,
            ]),
            'options' => $product->attributeOptions,
        ];
    }
}
