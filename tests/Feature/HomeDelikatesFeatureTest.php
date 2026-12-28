<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\HomeDelikates\Models\B2bInquiry;
use App\Modules\HomeDelikates\Models\CallbackRequest;
use App\Modules\HomeDelikates\Models\Category;
use App\Modules\HomeDelikates\Models\NotificationChannel;
use App\Modules\HomeDelikates\Models\Order;
use App\Modules\HomeDelikates\Models\Product;
use App\Modules\HomeDelikates\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomeDelikatesFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_PASSWORD = 'test-only-password';

    private const MANAGER_PASSWORD = 'manager-only-password';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('home-delikates.admin_username', 'prototype-admin');
        config()->set('home-delikates.admin_password_hash', hash('sha256', self::ADMIN_PASSWORD));
        config()->set('home-delikates.manager_username', 'prototype-manager');
        config()->set('home-delikates.manager_password_hash', hash('sha256', self::MANAGER_PASSWORD));
    }

    public function test_storefront_and_seeded_catalog_are_public_and_responsive(): void
    {
        $this->get('/denisnch1')
            ->assertOk()
            ->assertSee('Домашні делікатеси', false)
            ->assertSee('viewport', false);

        $response = $this->getJson('/denisnch1/api/catalog')
            ->assertOk()
            ->assertJsonPath('brand.name', 'Домашні делікатеси')
            ->assertJsonCount(12, 'products')
            ->assertJsonCount(6, 'categories')
            ->assertJsonCount(3, 'attributes');

        $this->assertSame('Домашня ковбаса', $response->json('products.0.name'));
    }

    public function test_catalog_can_be_filtered_by_category_and_search(): void
    {
        $this->getJson('/denisnch1/api/catalog?category=craft-sausages')
            ->assertOk()
            ->assertJsonCount(3, 'products')
            ->assertJsonPath('products.0.category.slug', 'craft-sausages');

        $this->getJson('/denisnch1/api/catalog?search=Балик')
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.name', 'Балик сиров’ялений');
    }

    public function test_customer_can_place_order_with_server_side_price_snapshot(): void
    {
        $variant = ProductVariant::query()->with('product')->firstOrFail();

        $desiredWeight = 700;
        $expectedTotal = (int) round($variant->price_per_100g_minor * $desiredWeight / 100);
        $response = $this->postJson('/denisnch1/api/orders', [
            'idempotency_key' => (string) Str::uuid(),
            'customer_name' => 'Олена Тестова',
            'phone' => '+380501112233',
            'email' => 'olena@example.test',
            'communication_channel' => 'telegram',
            'communication_recipient' => '@olena_test',
            'city' => 'Харків',
            'warehouse' => 'Відділення №1',
            'comment' => 'Зателефонуйте перед відправленням',
            'items' => [['variant_id' => $variant->id, 'desired_weight_grams' => $desiredWeight]],
        ])->assertCreated()->assertJsonPath('order.total_minor', $expectedTotal);

        $order = Order::query()->with('items')->firstOrFail();
        $this->assertSame('awaiting_confirmation', $order->status);
        $this->assertSame($variant->product->name, $order->items->first()->product_name);
        $this->assertSame($variant->price_per_100g_minor, $order->items->first()->price_per_100g_minor);
        $this->assertSame($desiredWeight, $order->items->first()->desired_weight_grams);
        $this->assertSame($expectedTotal, $order->estimated_total_minor);
        $this->assertSame($desiredWeight, $variant->fresh()->reserved_grams);
        $this->assertSame('telegram', $order->communication_channel);
        $this->assertSame('@olena_test', $order->communication_recipient);
        $this->assertSame('sms', $order->communication_fallback);
        $this->assertDatabaseCount('hd_notification_outbox', 2);
        $this->assertDatabaseHas('hd_notification_outbox', [
            'order_id' => $order->id,
            'event_type' => 'order.created',
            'audience' => 'customer',
            'channel' => 'telegram',
        ]);
        $this->assertNotEmpty($response->json('order.public_id'));
    }

    public function test_business_customer_can_submit_b2b_inquiry(): void
    {
        $this->postJson('/denisnch1/api/b2b', [
            'company' => 'Тестовий ресторан',
            'contact_name' => 'Андрій',
            'phone' => '+380501234567',
            'email' => 'b2b@example.test',
            'city' => 'Київ',
            'estimated_volume' => '30 кг на тиждень',
            'comment' => 'Потрібні зразки',
        ])->assertCreated();

        $this->assertDatabaseHas('hd_b2b_inquiries', [
            'company' => 'Тестовий ресторан',
            'status' => 'new',
        ]);
    }

    public function test_admin_area_uses_its_own_session_login(): void
    {
        $this->get('/denisnch1/admin')->assertRedirect('/denisnch1/admin/login');
        $this->get('/denisnch1/admin/login')
            ->assertOk()
            ->assertSee('Адміністрування', false);

        $this->post('/denisnch1/admin/login', [
            'username' => 'prototype-admin',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('username');

        $this->loginAsStoreAdmin();
        $this->get('/denisnch1/admin')
            ->assertOk()
            ->assertSee('Адміністрування', false)
            ->assertSee('Замовлення', false);
        $this->get('/denisnch1/admin/products')
            ->assertOk()
            ->assertSee('Домашня ковбаса', false);

        $this->post('/denisnch1/admin/logout')->assertRedirect('/denisnch1/admin/login');
        $this->get('/denisnch1/admin')->assertRedirect('/denisnch1/admin/login');
    }

    public function test_admin_can_create_category_attribute_and_product(): void
    {
        Storage::fake('public');
        $this->loginAsStoreAdmin();

        $this->post('/denisnch1/admin/categories', [
            'name' => 'Новинки',
            'slug' => 'new-products',
            'sort_order' => 50,
            'is_active' => '1',
        ])->assertRedirect();

        $this->post('/denisnch1/admin/attributes', [
            'name' => 'Формат',
            'slug' => 'format',
            'options' => "Нарізка\nЦілий шматок",
            'is_filterable' => '1',
        ])->assertRedirect();

        $category = Category::query()->where('slug', 'new-products')->firstOrFail();

        $this->post('/denisnch1/admin/products', [
            'name' => 'Тестова шинка',
            'slug' => 'test-ham',
            'sku_base' => 'TEST-HAM',
            'category_id' => $category->id,
            'short_description' => 'Новий тестовий товар',
            'description' => 'Докладний опис тестового товару.',
            'composition' => 'Свинина, спеції',
            'storage_conditions' => '0–6 °C',
            'shelf_life' => '10 діб',
            'visual_tone' => 'ruby',
            'sort_order' => 1,
            'is_featured' => '1',
            'is_active' => '1',
            'variant_label' => ['500 г'],
            'variant_sku' => ['TEST-HAM-500'],
            'variant_weight' => [500],
            'variant_price' => ['320.50'],
            'variant_wholesale_price' => ['280.00'],
            'variant_stock' => [12],
            'variant_price_per_100g' => ['64.10'],
            'variant_stock_grams' => [6000],
            'image' => UploadedFile::fake()->create('test-ham.jpg', 12, 'image/jpeg'),
            'image_alt' => 'Тестова шинка на дошці',
        ])->assertRedirect();

        $product = Product::query()->where('slug', 'test-ham')->with(['variants', 'images'])->firstOrFail();
        $this->assertTrue($product->is_active);
        $this->assertSame(32050, $product->variants->first()->retail_price_minor);
        $this->assertSame(6410, $product->variants->first()->price_per_100g_minor);
        $this->assertSame(6000, $product->variants->first()->stock_grams);
        $image = $product->images->firstOrFail();
        Storage::disk('public')->assertExists($image->path);
        $this->assertSame('Тестова шинка на дошці', $image->alt_text);
        $catalog = $this->getJson('/denisnch1/api/catalog?search=Тестова шинка')
            ->assertOk()
            ->assertJsonPath('products.0.images.0.url', route('home-delikates.product-images.show', $image));
        $this->get($catalog->json('products.0.images.0.url'))->assertOk();

        $this->patch("/denisnch1/admin/products/{$product->id}", [
            'name' => 'Тестова шинка',
            'slug' => 'test-ham',
            'sku_base' => 'TEST-HAM',
            'category_id' => $category->id,
            'is_active' => '1',
            'variant_label' => ['500 г'],
            'variant_sku' => ['TEST-HAM-500'],
            'variant_weight' => [500],
            'variant_price' => ['320.50'],
            'variant_wholesale_price' => ['280.00'],
            'variant_stock' => [12],
            'variant_price_per_100g' => ['64.10'],
            'variant_stock_grams' => [6000],
            'image' => UploadedFile::fake()->create('updated-ham.webp', 10, 'image/webp'),
            'image_alt' => 'Оновлене фото шинки',
        ])->assertRedirect();

        $product->refresh()->load('images');
        $this->assertCount(2, $product->images);
        $updatedImage = $product->images->firstWhere('is_primary', true);
        $this->assertNotNull($updatedImage);
        $this->assertSame('Оновлене фото шинки', $updatedImage->alt_text);
        Storage::disk('public')->assertExists($updatedImage->path);
        $this->getJson('/denisnch1/api/catalog?search=Тестова шинка')
            ->assertOk()
            ->assertJsonPath('products.0.images.0.url', route('home-delikates.product-images.show', $updatedImage))
            ->assertJsonPath('products.0.images.0.alt_text', 'Оновлене фото шинки');
        $this->assertDatabaseHas('hd_attributes', ['slug' => 'format', 'is_filterable' => true]);
        $this->assertDatabaseCount('hd_attribute_options', 13);
    }

    public function test_admin_can_update_order_and_b2b_statuses(): void
    {
        $this->loginAsStoreAdmin();
        $order = Order::query()->create([
            'public_id' => '11111111-1111-4111-8111-111111111111',
            'customer_name' => 'Клієнт', 'phone' => '+380500000000', 'city' => 'Київ',
            'warehouse' => '№1', 'subtotal_minor' => 10000,
        ]);
        $inquiry = B2bInquiry::query()->create([
            'company' => 'Компанія', 'contact_name' => 'Контакт', 'phone' => '+380500000000', 'city' => 'Київ',
        ]);

        $this->patch("/denisnch1/admin/orders/{$order->id}", [
            'status' => 'confirmed', 'payment_status' => 'pending',
        ])->assertRedirect();
        $this->patch("/denisnch1/admin/inquiries/{$inquiry->id}", [
            'status' => 'contacted',
        ])->assertRedirect();

        $this->assertDatabaseHas('hd_orders', ['id' => $order->id, 'status' => 'confirmed']);
        $this->assertDatabaseHas('hd_b2b_inquiries', ['id' => $inquiry->id, 'status' => 'contacted']);
    }

    public function test_admin_entities_have_separate_navigable_pages(): void
    {
        $this->loginAsStoreAdmin();

        foreach ([
            '/denisnch1/admin/orders',
            '/denisnch1/admin/products',
            '/denisnch1/admin/products/create',
            '/denisnch1/admin/categories',
            '/denisnch1/admin/attributes',
            '/denisnch1/admin/inventory',
            '/denisnch1/admin/customers',
            '/denisnch1/admin/callbacks',
            '/denisnch1/admin/claims',
            '/denisnch1/admin/notifications',
            '/denisnch1/admin/integrations',
            '/denisnch1/admin/team',
            '/denisnch1/admin/settings',
            '/denisnch1/admin/audit',
        ] as $path) {
            $this->get($path)->assertOk()->assertSee('Адміністрування', false);
        }
    }

    public function test_customer_can_request_callback_or_message_with_selected_channel(): void
    {
        $this->postJson('/denisnch1/api/callback-requests', [
            'name' => 'Олена Тестова Користувачка',
            'wants_call' => true,
            'callback_phone' => '+380501112233',
            'communication_channel' => 'telegram',
            'communication_recipient' => '@olena_test',
        ])->assertCreated()->assertJsonPath('message', 'Дякуємо! Ми передзвонимо вам.');

        $callback = CallbackRequest::query()->firstOrFail();
        $this->assertSame('Олена Тестова Користувачка', $callback->name);
        $this->assertTrue($callback->wants_call);
        $this->assertDatabaseHas('hd_notification_outbox', [
            'callback_request_id' => $callback->id,
            'event_type' => 'callback.created',
            'audience' => 'admin',
            'channel' => 'telegram',
        ]);

        $this->postJson('/denisnch1/api/callback-requests', [
            'name' => 'Ірина',
            'wants_call' => false,
            'communication_channel' => 'email',
            'communication_recipient' => 'iryna@example.test',
        ])->assertCreated()->assertJsonPath('message', 'Дякуємо! Ми зв’яжемося з вами обраним способом.');
    }

    public function test_telegram_integration_settings_store_identifiers_but_not_secrets(): void
    {
        $this->loginAsStoreAdmin();
        $channel = NotificationChannel::query()->where('key', 'telegram_admin')->firstOrFail();

        $this->patch("/denisnch1/admin/integrations/{$channel->id}", [
            'enabled' => '1',
            'public_identifier' => '@future_shop_bot',
            'destination_id' => '-1001234567890',
            'event_types' => ['order.created', 'callback.created'],
        ])->assertRedirect();

        $channel->refresh();
        $this->assertTrue($channel->enabled);
        $this->assertSame('-1001234567890', $channel->destination_id);
        $this->assertSame(['order.created', 'callback.created'], $channel->event_types);
        $this->assertArrayNotHasKey('token', $channel->getAttributes());
    }

    public function test_weight_rules_idempotency_and_reservation_release_are_enforced(): void
    {
        $variant = ProductVariant::query()->where('sold_by_weight', true)->firstOrFail();
        $key = (string) Str::uuid();
        $payload = [
            'idempotency_key' => $key,
            'customer_name' => 'Олена Тестова',
            'phone' => '+380501112233',
            'communication_channel' => 'sms',
            'communication_recipient' => '+380501112233',
            'city' => 'Київ',
            'warehouse' => 'Відділення №1',
            'items' => [['variant_id' => $variant->id, 'desired_weight_grams' => 700]],
        ];

        $this->postJson('/denisnch1/api/orders', $payload)->assertCreated();
        $this->postJson('/denisnch1/api/orders', $payload)->assertCreated();
        $this->assertDatabaseCount('hd_orders', 1);
        $this->assertSame(700, $variant->fresh()->reserved_grams);
        $this->assertDatabaseCount('hd_inventory_movements', 1);

        $changedPayload = $payload;
        $changedPayload['items'][0]['desired_weight_grams'] = 800;
        $this->postJson('/denisnch1/api/orders', $changedPayload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('idempotency_key');

        $invalid = $payload;
        $invalid['idempotency_key'] = (string) Str::uuid();
        $invalid['items'][0]['desired_weight_grams'] = 301;
        $this->postJson('/denisnch1/api/orders', $invalid)->assertUnprocessable();

        $this->loginAsStoreAdmin();
        $order = Order::query()->firstOrFail();
        $this->patch("/denisnch1/admin/orders/{$order->id}", [
            'status' => 'cancelled',
            'payment_status' => 'not_required',
        ])->assertRedirect();
        $this->assertSame(0, $variant->fresh()->reserved_grams);
        $this->assertSame('released', $order->fresh()->reservation_status);

        $this->patch("/denisnch1/admin/orders/{$order->id}", [
            'status' => 'cancelled',
            'payment_status' => 'not_required',
        ])->assertRedirect();
        $this->assertSame(0, $variant->fresh()->reserved_grams);
        $this->assertDatabaseCount('hd_inventory_movements', 2);
    }

    public function test_admin_weighing_requires_resolution_outside_tolerance_and_calculates_final_total(): void
    {
        $variant = ProductVariant::query()->where('sold_by_weight', true)->firstOrFail();
        $payload = [
            'idempotency_key' => (string) Str::uuid(),
            'customer_name' => 'Ірина Тестова',
            'phone' => '+380501112244',
            'communication_channel' => 'sms',
            'communication_recipient' => '+380501112244',
            'city' => 'Львів',
            'warehouse' => 'Відділення №2',
            'items' => [['variant_id' => $variant->id, 'desired_weight_grams' => 700]],
        ];
        $this->postJson('/denisnch1/api/orders', $payload)->assertCreated();
        $order = Order::query()->with('items')->firstOrFail();
        $item = $order->items->firstOrFail();
        $this->loginAsStoreAdmin();

        $this->patch("/denisnch1/admin/orders/{$order->id}/weigh", [
            'items' => [$item->id => ['actual_weight_grams' => 900]],
        ])->assertSessionHasErrors("items.{$item->id}");

        $this->patch("/denisnch1/admin/orders/{$order->id}/weigh", [
            'items' => [$item->id => [
                'actual_weight_grams' => 900,
                'exception_resolution' => 'customer_unreachable',
                'manager_note' => 'Два дзвінки без відповіді; повторити завтра.',
            ]],
        ])->assertRedirect();
        $this->assertSame('on_hold', $order->fresh()->fulfillment_status);
        $this->assertSame('active', $order->fresh()->reservation_status);
        $this->assertSame(700, $variant->fresh()->reserved_grams);
        $this->assertDatabaseHas('hd_order_events', ['order_id' => $order->id, 'event_type' => 'order.customer_unreachable']);
        $this->assertDatabaseHas('hd_notification_outbox', ['order_id' => $order->id, 'event_type' => 'order.attention_required']);

        $this->patch("/denisnch1/admin/orders/{$order->id}/weigh", [
            'items' => [$item->id => [
                'actual_weight_grams' => 900,
                'exception_resolution' => 'customer_approved',
                'manager_note' => 'Клієнт погодив телефоном.',
            ]],
        ])->assertRedirect();

        $expected = (int) round($variant->price_per_100g_minor * 900 / 100);
        $order->refresh();
        $this->assertSame('weighed', $order->fulfillment_status);
        $this->assertSame('consumed', $order->reservation_status);
        $this->assertSame($expected, $order->final_total_minor);
        $this->assertSame(900, $item->fresh()->actual_weight_grams);
        $this->assertDatabaseHas('hd_order_events', ['order_id' => $order->id, 'event_type' => 'order.weighed']);
        $this->assertDatabaseHas('hd_inventory_movements', ['order_id' => $order->id, 'type' => 'order_fulfilled']);

        $this->patch("/denisnch1/admin/orders/{$order->id}", [
            'status' => 'ready_to_ship',
            'payment_status' => 'pending',
            'payment_method' => 'manual_payment_link',
            'payment_link' => 'https://payments.example.test/order/demo',
            'delivery_method' => 'nova_poshta_warehouse',
            'tracking_number' => '20450000000000',
        ])->assertRedirect();
        $this->get("/denisnch1/order/{$order->public_id}")
            ->assertOk()
            ->assertSee('20450000000000', false)
            ->assertSee('https://payments.example.test/order/demo', false);
    }

    public function test_customer_is_normalized_status_page_is_private_by_token_and_cod_restriction_is_enforced(): void
    {
        $variant = ProductVariant::query()->where('sold_by_weight', true)->firstOrFail();
        $payload = [
            'idempotency_key' => (string) Str::uuid(),
            'customer_name' => 'Марія Тестова',
            'phone' => '050 111 22 55',
            'communication_channel' => 'sms',
            'communication_recipient' => '+380501112255',
            'city' => 'Одеса',
            'warehouse' => 'Відділення №3',
            'payment_method' => 'cod',
            'items' => [['variant_id' => $variant->id, 'desired_weight_grams' => 700]],
        ];
        $response = $this->postJson('/denisnch1/api/orders', $payload)->assertCreated();
        $order = Order::query()->firstOrFail();
        $this->assertSame('+380501112255', $order->phone);
        $this->assertDatabaseHas('hd_customers', ['phone' => '+380501112255']);
        $this->get($response->json('order.status_url'))
            ->assertOk()
            ->assertSee($order->items()->firstOrFail()->product_name, false)
            ->assertDontSee('+380501112255', false);
        $this->get('/denisnch1/order/00000000-0000-4000-8000-000000000000')->assertNotFound();

        $this->loginAsStoreAdmin();
        $customer = $order->customer()->firstOrFail();
        $this->patch("/denisnch1/admin/customers/{$customer->id}", [
            'cod_restricted' => '1',
            'cod_restriction_reason' => 'Не забрав попередню посилку',
        ])->assertRedirect();

        $payload['idempotency_key'] = (string) Str::uuid();
        $this->postJson('/denisnch1/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('payment_method');
        $payload['idempotency_key'] = (string) Str::uuid();
        $payload['payment_method'] = 'manual_payment_link';
        $this->postJson('/denisnch1/api/orders', $payload)->assertCreated();
    }

    public function test_manager_can_operate_orders_but_cannot_change_owner_only_inventory(): void
    {
        $variant = ProductVariant::query()->where('sold_by_weight', true)->firstOrFail();
        $this->post('/denisnch1/admin/login', [
            'username' => 'prototype-manager',
            'password' => self::MANAGER_PASSWORD,
        ])->assertRedirect('/denisnch1/admin');

        $this->get('/denisnch1/admin/orders')->assertOk();
        $this->get('/denisnch1/admin/integrations')->assertForbidden();
        $this->get('/denisnch1/admin/team')->assertForbidden();
        $this->patch("/denisnch1/admin/inventory/{$variant->id}", [
            'stock_grams' => 20000,
            'reason' => 'Спроба менеджера',
        ])->assertForbidden();
        $this->assertSame('manager', session('home_delikates_admin_role'));
    }

    public function test_required_legal_information_pages_are_available_and_marked_for_approval(): void
    {
        foreach (['contacts', 'privacy', 'delivery-payment', 'returns', 'offer'] as $document) {
            $this->get("/denisnch1/legal/{$document}")
                ->assertOk()
                ->assertSee('Домашні делікатеси', false);
        }

        $this->get('/denisnch1/legal/offer')
            ->assertSee('не чинна публічна оферта', false);
        $this->get('/denisnch1/legal/not-a-document')->assertNotFound();
    }

    public function test_storefront_has_indexable_entity_urls_metadata_sitemap_and_safe_robots(): void
    {
        $product = Product::query()->where('is_active', true)->firstOrFail();
        $category = Category::query()->where('is_active', true)->firstOrFail();

        $this->get("/denisnch1/products/{$product->slug}")
            ->assertOk()
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee($product->name, false)
            ->assertDontSee('data-website-id', false)
            ->assertDontSee('googletagmanager.com', false);

        $this->get("/denisnch1/categories/{$category->slug}")
            ->assertOk()
            ->assertSee($category->name, false);

        $this->get('/denisnch1/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('home-delikates.products.show', $product->slug), false)
            ->assertSee(route('home-delikates.categories.show', $category->slug), false);

        $this->get('/denisnch1/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /', false);
    }

    public function test_store_profile_and_neutral_commerce_shape_are_configuration_driven(): void
    {
        config()->set('home-delikates.store.name', 'Тестовий магазин');

        $this->get('/denisnch1')->assertOk()->assertSee('Тестовий магазин', false);
        $response = $this->getJson('/denisnch1/api/catalog')->assertOk();
        $this->assertSame('Тестовий магазин', $response->json('brand.name'));
        $this->assertSame('measured', $response->json('products.0.variants.0.commerce.sale_mode'));
        $this->assertSame('g', $response->json('products.0.variants.0.commerce.unit'));
        $this->assertSame(100, $response->json('products.0.variants.0.commerce.price_basis_quantity'));
    }

    public function test_fixed_product_uses_piece_price_and_transactional_reservation(): void
    {
        $product = Product::query()->firstOrFail();
        $variant = $product->variants()->create([
            'sku' => 'FIXED-BOX',
            'label' => 'Подарункова коробка',
            'retail_price_minor' => 18000,
            'stock_quantity' => 8,
            'reserved_quantity' => 0,
            'sold_by_weight' => false,
            'minimum_quantity' => 1,
            'is_active' => true,
        ]);

        $response = $this->postJson('/denisnch1/api/orders', [
            'idempotency_key' => (string) Str::uuid(),
            'customer_name' => 'Покупець Штучного Товару',
            'phone' => '+380501112244',
            'communication_channel' => 'sms',
            'communication_recipient' => '+380501112244',
            'city' => 'Київ',
            'warehouse' => 'Відділення №2',
            'items' => [['variant_id' => $variant->id, 'quantity' => 2]],
        ])->assertCreated()->assertJsonPath('order.total_minor', 36000);

        $order = Order::query()->with('items')->where('public_id', $response->json('order.public_id'))->firstOrFail();
        $this->assertSame(2, $order->items->first()->quantity);
        $this->assertNull($order->items->first()->desired_weight_grams);
        $this->assertSame(2, $variant->fresh()->reserved_quantity);

        $this->loginAsStoreAdmin();
        $this->patch("/denisnch1/admin/orders/{$order->id}/weigh", [
            'items' => [$order->items->first()->id => ['actual_weight_grams' => 0]],
        ])->assertRedirect();

        $this->assertSame(6, $variant->fresh()->stock_quantity);
        $this->assertSame(0, $variant->fresh()->reserved_quantity);
        $this->assertSame(36000, $order->fresh()->final_total_minor);
    }

    public function test_catalog_exposes_fixed_and_measured_products_through_same_contract(): void
    {
        $product = Product::query()->firstOrFail();
        $variant = $product->variants()->create([
            'sku' => 'FIXED-CONTRACT',
            'label' => 'Упаковка',
            'retail_price_minor' => 12500,
            'stock_quantity' => 4,
            'reserved_quantity' => 1,
            'sold_by_weight' => false,
            'minimum_quantity' => 1,
            'is_active' => true,
        ]);

        $payload = $this->getJson('/denisnch1/api/catalog')->assertOk()->json('products');
        $fixed = collect($payload)->flatMap(fn (array $item): array => $item['variants'])
            ->firstWhere('id', $variant->id);

        $this->assertSame('fixed', $fixed['commerce']['sale_mode']);
        $this->assertSame('piece', $fixed['commerce']['unit']);
        $this->assertSame(12500, $fixed['commerce']['price_minor']);
        $this->assertSame(3, $fixed['commerce']['available_quantity']);
    }

    public function test_seo_fields_slug_redirect_and_health_are_ready_for_standalone(): void
    {
        $category = Category::query()->firstOrFail();
        $oldSlug = $category->slug;
        $newSlug = $oldSlug.'-updated';
        $this->loginAsStoreAdmin();

        $this->patch("/denisnch1/admin/categories/{$category->id}", [
            'name' => $category->name,
            'slug' => $newSlug,
            'meta_title' => 'SEO назва категорії',
            'meta_description' => 'SEO опис категорії для пошукової видачі.',
            'sort_order' => $category->sort_order,
            'is_active' => 1,
        ])->assertRedirect();

        $this->get("/denisnch1/categories/{$oldSlug}")
            ->assertMovedPermanently()
            ->assertRedirect("/denisnch1/categories/{$newSlug}");
        $this->get("/denisnch1/categories/{$newSlug}")
            ->assertOk()
            ->assertSee('SEO назва категорії', false)
            ->assertSee('SEO опис категорії для пошукової видачі.', false);
        $this->getJson('/denisnch1/up')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    private function loginAsStoreAdmin(): void
    {
        $this->post('/denisnch1/admin/login', [
            'username' => 'prototype-admin',
            'password' => self::ADMIN_PASSWORD,
        ])->assertRedirect('/denisnch1/admin');
    }
}
