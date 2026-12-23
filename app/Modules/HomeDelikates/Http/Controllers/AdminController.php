<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\HomeDelikates\Models\Attribute;
use App\Modules\HomeDelikates\Models\AttributeOption;
use App\Modules\HomeDelikates\Models\B2bInquiry;
use App\Modules\HomeDelikates\Models\CallbackRequest;
use App\Modules\HomeDelikates\Models\Category;
use App\Modules\HomeDelikates\Models\NotificationChannel;
use App\Modules\HomeDelikates\Models\NotificationOutbox;
use App\Modules\HomeDelikates\Models\Order;
use App\Modules\HomeDelikates\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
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
        $order->load(['items', 'notifications']);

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
        return $this->adminView('placeholder', 'Залишки', ['description' => 'Тут буде облік вагових залишків, резервів і ручних коригувань.']);
    }

    public function customers(): View
    {
        return $this->adminView('placeholder', 'Клієнти', ['description' => 'Тут будуть контакти, канали зв’язку, історія замовлень і обмеження після неотриманої посилки.']);
    }

    public function claims(): View
    {
        return $this->adminView('placeholder', 'Претензії', ['description' => 'Тут буде черга звернень, фото, повернення коштів і заміни товару.']);
    }

    public function team(): View
    {
        return $this->adminView('placeholder', 'Команда та ролі', ['description' => 'Тут будуть облікові записи owner/manager і матриця дозволів.']);
    }

    public function settings(): View
    {
        return $this->adminView('placeholder', 'Налаштування', ['description' => 'Тут будуть календар, правила пакування, контент і feature flags магазину.']);
    }

    public function audit(): View
    {
        return $this->adminView('placeholder', 'Аудит', ['description' => 'Тут буде журнал змін замовлень, залишків, інтеграцій і дій адміністраторів.']);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'unique:hd_categories,slug'],
            'parent_id' => ['nullable', 'integer', 'exists:hd_categories,id'],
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
            'is_active' => ['nullable', 'boolean'],
        ]);
        $category->update([...$data, 'is_active' => $request->boolean('is_active')]);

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
        $product->update($this->productData($request, $product));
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
        ]);
        $order->update($data);

        return back()->with('success', 'Статус замовлення оновлено.');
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
            'variant_weight' => ['required', 'array', 'min:1', 'max:20'],
            'variant_weight.*' => ['nullable', 'integer', 'min:1'],
            'variant_price' => ['required', 'array', 'min:1', 'max:20'],
            'variant_price.*' => ['required', 'numeric', 'min:0'],
            'variant_wholesale_price' => ['required', 'array', 'min:1', 'max:20'],
            'variant_wholesale_price.*' => ['nullable', 'numeric', 'min:0'],
            'variant_stock' => ['required', 'array', 'min:1', 'max:20'],
            'variant_stock.*' => ['nullable', 'integer', 'min:0'],
        ]);

        return [
            'name' => $data['name'], 'slug' => ($data['slug'] ?? '') ?: Str::slug($data['name']),
            'sku_base' => ($data['sku_base'] ?? '') ?: null, 'category_id' => $data['category_id'],
            'short_description' => $data['short_description'] ?? null, 'description' => $data['description'] ?? null,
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
                $product->variants()->create([
                    'label' => $label, 'sku' => $request->input("variant_sku.{$index}"),
                    'weight_grams' => $request->input("variant_weight.{$index}") ?: null,
                    'retail_price_minor' => (int) round(((float) $request->input("variant_price.{$index}")) * 100),
                    'wholesale_price_minor' => $request->input("variant_wholesale_price.{$index}") === null || $request->input("variant_wholesale_price.{$index}") === ''
                        ? null : (int) round(((float) $request->input("variant_wholesale_price.{$index}")) * 100),
                    'stock_quantity' => $request->input("variant_stock.{$index}") === null || $request->input("variant_stock.{$index}") === ''
                        ? null : (int) $request->input("variant_stock.{$index}"),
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
}
