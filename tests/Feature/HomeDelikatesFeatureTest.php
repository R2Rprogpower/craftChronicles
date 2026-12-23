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
use Tests\TestCase;

class HomeDelikatesFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_PASSWORD = 'test-only-password';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('home-delikates.admin_username', 'prototype-admin');
        config()->set('home-delikates.admin_password_hash', hash('sha256', self::ADMIN_PASSWORD));
    }

    public function test_storefront_and_seeded_catalog_are_public_and_responsive(): void
    {
        $this->get('/denisnch1')
            ->assertOk()
            ->assertSee('Вкусный узелёк', false)
            ->assertSee('viewport', false);

        $response = $this->getJson('/denisnch1/api/catalog')
            ->assertOk()
            ->assertJsonPath('brand.name', 'Вкусный узелёк')
            ->assertJsonCount(12, 'products')
            ->assertJsonCount(6, 'categories')
            ->assertJsonCount(3, 'attributes');

        $this->assertSame('Домашня ковбаса', $response->json('products.0.name'));
    }

    public function test_catalog_can_be_filtered_by_category_and_search(): void
    {
        $this->getJson('/denisnch1/api/catalog?category=gift-boxes')
            ->assertOk()
            ->assertJsonCount(2, 'products')
            ->assertJsonPath('products.0.category.slug', 'gift-boxes');

        $this->getJson('/denisnch1/api/catalog?search=Балик')
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.name', 'Балик сиров’ялений');
    }

    public function test_customer_can_place_order_with_server_side_price_snapshot(): void
    {
        $variant = ProductVariant::query()->with('product')->firstOrFail();

        $response = $this->postJson('/denisnch1/api/orders', [
            'customer_name' => 'Олена Тестова',
            'phone' => '+380501112233',
            'email' => 'olena@example.test',
            'communication_channel' => 'telegram',
            'communication_recipient' => '@olena_test',
            'city' => 'Харків',
            'warehouse' => 'Відділення №1',
            'comment' => 'Зателефонуйте перед відправленням',
            'items' => [['variant_id' => $variant->id, 'quantity' => 2]],
        ])->assertCreated()->assertJsonPath('order.total_minor', $variant->retail_price_minor * 2);

        $order = Order::query()->with('items')->firstOrFail();
        $this->assertSame('awaiting_confirmation', $order->status);
        $this->assertSame($variant->product->name, $order->items->first()->product_name);
        $this->assertSame($variant->retail_price_minor, $order->items->first()->unit_price_minor);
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
            'image' => UploadedFile::fake()->create('test-ham.jpg', 12, 'image/jpeg'),
            'image_alt' => 'Тестова шинка на дошці',
        ])->assertRedirect();

        $product = Product::query()->where('slug', 'test-ham')->with(['variants', 'images'])->firstOrFail();
        $this->assertTrue($product->is_active);
        $this->assertSame(32050, $product->variants->first()->retail_price_minor);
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

    private function loginAsStoreAdmin(): void
    {
        $this->post('/denisnch1/admin/login', [
            'username' => 'prototype-admin',
            'password' => self::ADMIN_PASSWORD,
        ])->assertRedirect('/denisnch1/admin');
    }
}
