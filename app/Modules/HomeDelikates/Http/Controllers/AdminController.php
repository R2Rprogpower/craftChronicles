<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\HomeDelikates\Models\Attribute;
use App\Modules\HomeDelikates\Models\AttributeOption;
use App\Modules\HomeDelikates\Models\B2bInquiry;
use App\Modules\HomeDelikates\Models\CallbackRequest;
use App\Modules\HomeDelikates\Models\Category;
use App\Modules\HomeDelikates\Models\Customer;
use App\Modules\HomeDelikates\Models\InventoryMovement;
use App\Modules\HomeDelikates\Models\NotificationChannel;
use App\Modules\HomeDelikates\Models\NotificationOutbox;
use App\Modules\HomeDelikates\Models\Order;
use App\Modules\HomeDelikates\Models\OrderEvent;
use App\Modules\HomeDelikates\Models\Product;
use App\Modules\HomeDelikates\Models\ProductVariant;
use App\Modules\HomeDelikates\Models\SlugRedirect;
use App\Modules\HomeDelikates\Services\OrderWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function __construct(private readonly OrderWorkflowService $orderWorkflow) {}

    public function index(): View
    {
        return $this->adminView('dashboard', 'Огляд', [
            'stats' => [
                'products' => Product::query()->count(),
                'categories' => Category::query()->count(),
                'orders' => Order::query()->count(),
                'pendingNotifications' => NotificationOutbox::query()->where('status', 'pending')->count(),
                'callbacks' => CallbackRequest::query()->where('status', 'new')->count(),
            ],
            'orders' => Order::query()->with('items')->latest()->limit(8)->get(),
            'notifications' => NotificationOutbox::query()->latest()->limit(8)->get(),
        ]);
    }

    public function categories(): View
    {
        return $this->adminView('categories', 'Категорії', [
            'categories' => Category::query()->withCount('products')->orderBy('sort_order')->get(),
        ]);
    }

    public function attributes(): View
    {
        return $this->adminView('attributes', 'Атрибути', [
            'attributes' => Attribute::query()->with('options')->orderBy('sort_order')->get(),
        ]);
    }

    public function products(): View
    {
        return $this->adminView('products', 'Товари', [
            'products' => Product::query()->with(['category', 'variants', 'images'])->orderBy('sort_order')->get(),
        ]);
    }

    public function createProduct(): View
    {
        return $this->productFormView(null, 'Новий товар');
    }

    public function editProduct(Product $product): View
    {
        $product->load(['variants', 'attributeOptions', 'images']);

        return $this->productFormView($product, 'Редагування товару');
    }

    public function orders(): View
    {
        return $this->adminView('orders', 'Замовлення', [
            'orders' => Order::query()->with('items')->latest()->paginate(30)->withQueryString(),
        ]);
    }

    public function showOrder(Order $order): View
    {
        $order->load(['items', 'notifications', 'events']);

        return $this->adminView('order', 'Замовлення '.substr($order->public_id, 0, 8), compact('order'));
    }

    public function inquiries(): View
    {
        return $this->adminView('inquiries', 'B2B-заявки', [
            'inquiries' => B2bInquiry::query()->latest()->paginate(30)->withQueryString(),
        ]);
    }

    public function callbacks(): View
    {
        return $this->adminView('callbacks', 'Прохання передзвонити', [
            'callbacks' => CallbackRequest::query()->latest()->paginate(30)->withQueryString(),
        ]);
    }

    public function notifications(): View
    {
        return $this->adminView('notifications', 'Сповіщення', [
            'notifications' => NotificationOutbox::query()->with('order')->latest()->paginate(40)->withQueryString(),
        ]);
    }

    public function integrations(): View
    {
        $this->requireOwner(request());

        return $this->adminView('integrations', 'Інтеграції', [
            'channels' => NotificationChannel::query()->orderBy('audience')->orderBy('display_name')->get(),
            'secretConfigured' => [
                'telegram_admin' => filled(config('home-delikates.notifications.telegram_bot_token')),
                'telegram_customer' => filled(config('home-delikates.notifications.telegram_bot_token')),
                'sms_customer' => filled(config('home-delikates.notifications.sms_api_token')),
                'whatsapp_customer' => filled(config('home-delikates.notifications.whatsapp_api_token')),
                'viber_customer' => filled(config('home-delikates.notifications.viber_api_token')),
                'email_customer' => filled(config('mail.default')),
            ],
        ]);
    }

    public function inventory(): View
    {
        return $this->adminView('inventory', 'Залишки', [
            'variants' => ProductVariant::query()->with('product')->where('sold_by_weight', true)->orderBy('product_id')->get(),
            'movements' => InventoryMovement::query()->with(['variant.product', 'order'])->latest()->limit(80)->get(),
        ]);
    }

    public function customers(): View
    {
        return $this->adminView('customers', 'Клієнти', [
            'customers' => Customer::query()->withCount('orders')->latest()->paginate(40)->withQueryString(),
        ]);
    }

    public function claims(): View
    {
        return $this->adminView('placeholder', 'Претензії', ['description' => 'Тут буде черга звернень, фото, повернення коштів і заміни товару.']);
    }

    public function team(): View
    {
        $this->requireOwner(request());

        return $this->adminView('team', 'Команда та ролі', [
            'ownerUsername' => config('home-delikates.admin_username'),
            'managerUsername' => config('home-delikates.manager_username'),
        ]);
    }

    public function settings(): View
    {
        $this->requireOwner(request());

        return $this->adminView('placeholder', 'Налаштування', ['description' => 'Тут будуть календар, правила пакування, контент і feature flags магазину.']);
    }

    public function audit(): View
    {
        return $this->adminView('audit', 'Аудит', [
            'events' => OrderEvent::query()->with('order')->latest()->paginate(50)->withQueryString(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'unique:hd_categories,slug'],
            'parent_id' => ['nullable', 'integer', 'exists:hd_categories,id'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        Category::query()->create([...$data, 'slug' => ($data['slug'] ?? '') ?: Str::slug($data['name']), 'is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Категорію створено.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', Rule::unique('hd_categories', 'slug')->ignore($category->id)],
            'sort_order' => ['required', 'integer', 'min:0'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $oldSlug = $category->slug;
        $category->update([...$data, 'is_active' => $request->boolean('is_active')]);
        if ($oldSlug !== $category->slug) {
            SlugRedirect::query()->updateOrCreate(
                ['entity_type' => 'category', 'old_slug' => $oldSlug],
                ['entity_id' => $category->id],
            );
        }

        return back()->with('success', 'Категорію оновлено.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        abort_if($category->products()->exists(), 422, 'Спочатку перенесіть товари з категорії.');
        $category->delete();

        return back()->with('success', 'Категорію видалено.');
    }

    public function storeAttribute(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:hd_attributes,slug'],
            'options' => ['required', 'string', 'max:2000'],
            'is_filterable' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $attribute = Attribute::query()->create([
                'name' => $data['name'], 'slug' => ($data['slug'] ?? '') ?: Str::slug($data['name']),
                'is_filterable' => $request->boolean('is_filterable'),
            ]);
            foreach ($this->optionNames($data['options']) as $index => $name) {
                $attribute->options()->create(['name' => $name, 'slug' => Str::slug($name), 'sort_order' => $index + 1]);
            }
        });

        return back()->with('success', 'Атрибут створено.');
    }

    public function destroyAttribute(Attribute $attribute): RedirectResponse
    {
        $attribute->delete();

        return back()->with('success', 'Атрибут видалено.');
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $product = Product::query()->create($this->productData($request));
        $this->syncProductDetails($request, $product);

        return back()->with('success', 'Товар створено.');
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $oldSlug = $product->slug;
        $product->update($this->productData($request, $product));
        if ($oldSlug !== $product->slug) {
            SlugRedirect::query()->updateOrCreate(
                ['entity_type' => 'product', 'old_slug' => $oldSlug],
                ['entity_id' => $product->id],
            );
        }
        $this->syncProductDetails($request, $product);

        return back()->with('success', 'Товар оновлено.');
    }

    public function destroyProduct(Product $product): RedirectResponse
    {
        $product->update(['is_active' => false]);
        $product->delete();

        return back()->with('success', 'Товар архівовано.');
    }

    public function updateOrder(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['awaiting_confirmation', 'confirmed', 'preparing', 'ready_to_ship', 'shipped', 'completed', 'cancelled'])],
            'payment_status' => ['required', Rule::in(['not_required', 'pending', 'paid', 'failed', 'refunded'])],
            'delivery_method' => ['nullable', Rule::in(['nova_poshta_warehouse', 'nova_poshta_courier'])],
            'tracking_number' => ['nullable', 'string', 'max:80'],
            'payment_method' => ['nullable', Rule::in(['cod', 'manual_payment_link'])],
            'payment_link' => ['nullable', 'url', 'max:1000'],
        ]);
        $old = $order->only(['status', 'payment_status']);
        $order->update($data);
        $order->events()->create([
            'event_type' => 'order.status_changed',
            'actor' => $this->actor(),
            'old_values' => $old,
            'new_values' => $data,
        ]);
        if ($data['status'] === 'cancelled') {
            $this->orderWorkflow->releaseReservation($order, $this->actor(), 'Замовлення скасовано адміністратором');
        }

        return back()->with('success', 'Статус замовлення оновлено.');
    }

    public function weighOrder(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.actual_weight_grams' => ['required', 'integer', 'min:0', 'max:50000'],
            'items.*.exception_resolution' => ['nullable', Rule::in(['customer_approved', 'replaced', 'removed', 'customer_unreachable', 'hold'])],
            'items.*.manager_note' => ['nullable', 'string', 'max:2000'],
        ]);
        /** @var array<int, array{actual_weight_grams: int, exception_resolution: string|null, manager_note: string|null}> $measurements */
        $measurements = [];
        /** @var array<string|int, array<string, mixed>> $submittedItems */
        $submittedItems = $data['items'];
        foreach ($submittedItems as $id => $item) {
            $measurements[(int) $id] = [
                'actual_weight_grams' => (int) $item['actual_weight_grams'],
                'exception_resolution' => isset($item['exception_resolution']) && is_string($item['exception_resolution']) ? $item['exception_resolution'] : null,
                'manager_note' => isset($item['manager_note']) && is_string($item['manager_note']) ? $item['manager_note'] : null,
            ];
        }
        $this->orderWorkflow->finalizeWeights($order, $measurements, $this->actor());

        return back()->with('success', 'Фактичну вагу та підсумок зафіксовано.');
    }

    public function updateInventory(Request $request, ProductVariant $variant): RedirectResponse
    {
        $this->requireOwner($request);
        $data = $request->validate([
            'stock_grams' => ['required', 'integer', 'min:0', 'max:100000000'],
            'reason' => ['required', 'string', 'max:240'],
        ]);
        $this->orderWorkflow->adjustInventory(
            $variant,
            (int) $data['stock_grams'],
            $this->actor(),
            $data['reason'],
        );

        return back()->with('success', 'Залишок скориговано та записано в аудит.');
    }

    public function updateInquiry(Request $request, B2bInquiry $inquiry): RedirectResponse
    {
        $inquiry->update($request->validate(['status' => ['required', Rule::in(['new', 'contacted', 'qualified', 'closed'])]]));

        return back()->with('success', 'Статус B2B-заявки оновлено.');
    }

    public function updateCallback(Request $request, CallbackRequest $callbackRequest): RedirectResponse
    {
        $callbackRequest->update($request->validate([
            'status' => ['required', Rule::in(['new', 'in_progress', 'completed', 'cancelled'])],
        ]));

        return back()->with('success', 'Статус звернення оновлено.');
    }

    public function updateNotificationChannel(Request $request, NotificationChannel $notificationChannel): RedirectResponse
    {
        $this->requireOwner($request);
        $data = $request->validate([
            'public_identifier' => ['nullable', 'string', 'max:180'],
            'destination_id' => ['nullable', 'string', 'max:180'],
            'event_types' => ['nullable', 'array'],
            'event_types.*' => ['string', Rule::in([
                'order.created', 'order.attention_required', 'order.customer_unreachable',
                'callback.created',
                'payment.failed', 'payment.expiring', 'notification.failed',
                'claim.created', 'integration.manual_action_required',
            ])],
        ]);

        $notificationChannel->update([
            ...$data,
            'enabled' => $request->boolean('enabled'),
            'event_types' => array_values($data['event_types'] ?? []),
        ]);

        return back()->with('success', 'Налаштування каналу збережено.');
    }

    public function updateCustomer(Request $request, Customer $customer): RedirectResponse
    {
        $this->requireOwner($request);
        $data = $request->validate([
            'cod_restriction_reason' => ['nullable', 'string', 'max:240', Rule::requiredIf($request->boolean('cod_restricted'))],
        ]);
        $customer->update([
            'cod_restricted' => $request->boolean('cod_restricted'),
            'cod_restriction_reason' => $request->boolean('cod_restricted') ? $data['cod_restriction_reason'] : null,
        ]);

        return back()->with('success', 'Обмеження клієнта оновлено.');
    }

    /** @return array<string, mixed> */
    private function productData(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('hd_products', 'slug')->ignore($product?->id)],
            'sku_base' => ['nullable', 'string', 'max:80', Rule::unique('hd_products', 'sku_base')->ignore($product?->id)],
            'category_id' => ['required', 'integer', 'exists:hd_categories,id'],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:10000'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'composition' => ['nullable', 'string', 'max:3000'],
            'storage_conditions' => ['nullable', 'string', 'max:240'],
            'shelf_life' => ['nullable', 'string', 'max:120'],
            'visual_tone' => ['nullable', 'string', 'max:30'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'attribute_options' => ['nullable', 'array'],
            'attribute_options.*' => ['integer', 'exists:hd_attribute_options,id'],
            'image' => ['nullable', 'image', 'max:8192'],
            'image_alt' => ['nullable', 'string', 'max:180'],
            'variant_label' => ['required', 'array', 'min:1', 'max:20'],
            'variant_label.*' => ['required', 'string', 'max:100'],
            'variant_sku' => ['required', 'array', 'min:1', 'max:20'],
            'variant_sku.*' => ['required', 'string', 'max:100'],
            'variant_sale_mode' => ['nullable', 'array', 'min:1', 'max:20'],
            'variant_sale_mode.*' => ['required', Rule::in(['measured', 'fixed'])],
            'variant_weight' => ['required', 'array', 'min:1', 'max:20'],
            'variant_weight.*' => ['nullable', 'integer', 'min:1'],
            'variant_price' => ['required', 'array', 'min:1', 'max:20'],
            'variant_price.*' => ['required', 'numeric', 'min:0'],
            'variant_wholesale_price' => ['required', 'array', 'min:1', 'max:20'],
            'variant_wholesale_price.*' => ['nullable', 'numeric', 'min:0'],
            'variant_stock' => ['required', 'array', 'min:1', 'max:20'],
            'variant_stock.*' => ['nullable', 'integer', 'min:0'],
            'variant_price_per_100g' => ['required', 'array', 'min:1', 'max:20'],
            'variant_price_per_100g.*' => ['nullable', 'numeric', 'min:0.01'],
            'variant_stock_grams' => ['required', 'array', 'min:1', 'max:20'],
            'variant_stock_grams.*' => ['nullable', 'integer', 'min:0'],
        ]);

        return [
            'name' => $data['name'], 'slug' => ($data['slug'] ?? '') ?: Str::slug($data['name']),
            'sku_base' => ($data['sku_base'] ?? '') ?: null, 'category_id' => $data['category_id'],
            'short_description' => $data['short_description'] ?? null, 'description' => $data['description'] ?? null,
            'meta_title' => $data['meta_title'] ?? null, 'meta_description' => $data['meta_description'] ?? null,
            'composition' => $data['composition'] ?? null, 'storage_conditions' => $data['storage_conditions'] ?? null,
            'shelf_life' => $data['shelf_life'] ?? null, 'visual_tone' => ($data['visual_tone'] ?? '') ?: 'smoke',
            'sort_order' => $data['sort_order'] ?? 0, 'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function syncProductDetails(Request $request, Product $product): void
    {
        DB::transaction(function () use ($request, $product): void {
            $rawOptionIds = $request->input('attribute_options', []);
            /** @var list<mixed> $optionInput */
            $optionInput = is_array($rawOptionIds) ? array_values($rawOptionIds) : [];
            $optionIds = collect($optionInput)->map(fn (mixed $id): int => (int) $id)->unique();
            /** @var \Illuminate\Database\Eloquent\Collection<int, AttributeOption> $options */
            $options = AttributeOption::query()->whereIn('id', $optionIds)->get();
            $product->attributeOptions()->sync($options->mapWithKeys(fn (AttributeOption $option) => [$option->id => ['attribute_id' => $option->attribute_id]])->all());

            $product->variants()->delete();
            foreach ($request->input('variant_label', []) as $index => $label) {
                $soldByWeight = $request->input("variant_sale_mode.{$index}", 'measured') !== 'fixed';
                $retailPrice = (int) round(((float) $request->input("variant_price.{$index}")) * 100);
                $product->variants()->create([
                    'label' => $label, 'sku' => $request->input("variant_sku.{$index}"),
                    'weight_grams' => $request->input("variant_weight.{$index}") ?: null,
                    'retail_price_minor' => $retailPrice,
                    'wholesale_price_minor' => $request->input("variant_wholesale_price.{$index}") === null || $request->input("variant_wholesale_price.{$index}") === ''
                        ? null : (int) round(((float) $request->input("variant_wholesale_price.{$index}")) * 100),
                    'stock_quantity' => $request->input("variant_stock.{$index}") === null || $request->input("variant_stock.{$index}") === ''
                        ? null : (int) $request->input("variant_stock.{$index}"),
                    'sold_by_weight' => $soldByWeight,
                    'price_per_100g_minor' => $soldByWeight
                        ? (int) round(((float) $request->input("variant_price_per_100g.{$index}")) * 100)
                        : null,
                    'minimum_order_grams' => $soldByWeight ? 300 : 1,
                    'weight_step_grams' => $soldByWeight ? 100 : 1,
                    'stock_grams' => ! $soldByWeight || $request->input("variant_stock_grams.{$index}") === null || $request->input("variant_stock_grams.{$index}") === ''
                        ? null : (int) $request->input("variant_stock_grams.{$index}"),
                    'reserved_grams' => 0,
                    'reserved_quantity' => 0,
                    'minimum_quantity' => 1, 'is_active' => true,
                ]);
            }

            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('home-delikates/products', 'public');
                if (! is_string($path) || $path === '') {
                    throw ValidationException::withMessages([
                        'image' => 'Не вдалося зберегти фото. Спробуйте ще раз або зверніться до адміністратора.',
                    ]);
                }
                $product->images()->update(['is_primary' => false]);
                $product->images()->create(['path' => $path, 'alt_text' => $request->input('image_alt') ?: $product->name, 'is_primary' => true]);
            }
        });
    }

    /** @return list<string> */
    private function optionNames(string $value): array
    {
        return collect(preg_split('/[,\n]+/u', $value) ?: [])
            ->map(fn (string $option) => trim($option))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** @param array<string, mixed> $data */
    private function adminView(string $section, string $title, array $data = []): View
    {
        return view('home-delikates.admin', [...$data, 'section' => $section, 'title' => $title]);
    }

    private function productFormView(?Product $product, string $title): View
    {
        return $this->adminView('product-form', $title, [
            'product' => $product,
            'categories' => Category::query()->orderBy('sort_order')->get(),
            'attributes' => Attribute::query()->with('options')->orderBy('sort_order')->get(),
        ]);
    }

    private function actor(): string
    {
        return (string) request()->session()->get('home_delikates_admin_username', config('home-delikates.admin_username'));
    }

    private function requireOwner(Request $request): void
    {
        abort_unless($request->session()->get('home_delikates_admin_role') === 'owner', 403, 'Ця дія доступна лише власнику.');
    }
}
