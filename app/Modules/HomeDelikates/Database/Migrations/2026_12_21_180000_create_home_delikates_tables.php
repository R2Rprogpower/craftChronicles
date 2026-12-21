<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hd_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('hd_categories')->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('hd_attributes', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->boolean('is_filterable')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('hd_attribute_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attribute_id')->constrained('hd_attributes')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('slug', 120);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['attribute_id', 'slug']);
        });

        Schema::create('hd_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('hd_categories')->nullOnDelete();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->string('sku_base', 80)->nullable()->unique();
            $table->string('short_description', 300)->nullable();
            $table->text('description')->nullable();
            $table->text('composition')->nullable();
            $table->string('storage_conditions', 240)->nullable();
            $table->string('shelf_life', 120)->nullable();
            $table->string('visual_tone', 30)->default('smoke');
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('hd_product_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('hd_products')->cascadeOnDelete();
            $table->string('sku', 100)->unique();
            $table->string('label', 100);
            $table->unsignedInteger('weight_grams')->nullable();
            $table->unsignedBigInteger('retail_price_minor');
            $table->unsignedBigInteger('wholesale_price_minor')->nullable();
            $table->unsignedInteger('minimum_quantity')->default(1);
            $table->unsignedInteger('stock_quantity')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('hd_product_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('hd_products')->cascadeOnDelete();
            $table->string('path', 500);
            $table->string('alt_text', 180)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('hd_product_attribute_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('hd_products')->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained('hd_attributes')->cascadeOnDelete();
            $table->foreignId('option_id')->constrained('hd_attribute_options')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['product_id', 'attribute_id', 'option_id'], 'hd_product_attribute_unique');
        });

        Schema::create('hd_orders', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('status', 40)->default('awaiting_confirmation')->index();
            $table->string('payment_status', 40)->default('not_required')->index();
            $table->string('customer_name', 140);
            $table->string('phone', 40);
            $table->string('email', 180)->nullable();
            $table->string('city', 140);
            $table->string('warehouse', 240);
            $table->text('comment')->nullable();
            $table->unsignedBigInteger('subtotal_minor');
            $table->string('currency', 3)->default('UAH');
            $table->timestamps();
        });

        Schema::create('hd_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('hd_orders')->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('hd_product_variants')->nullOnDelete();
            $table->string('sku', 100);
            $table->string('product_name', 160);
            $table->string('variant_label', 100);
            $table->unsignedBigInteger('unit_price_minor');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('line_total_minor');
            $table->timestamps();
        });

        Schema::create('hd_b2b_inquiries', function (Blueprint $table): void {
            $table->id();
            $table->string('company', 180);
            $table->string('contact_name', 140);
            $table->string('phone', 40);
            $table->string('email', 180)->nullable();
            $table->string('city', 140);
            $table->string('estimated_volume', 140)->nullable();
            $table->text('comment')->nullable();
            $table->string('status', 40)->default('new')->index();
            $table->timestamps();
        });

        $this->seedDemoCatalog();
    }

    public function down(): void
    {
        Schema::dropIfExists('hd_b2b_inquiries');
        Schema::dropIfExists('hd_order_items');
        Schema::dropIfExists('hd_orders');
        Schema::dropIfExists('hd_product_attribute_values');
        Schema::dropIfExists('hd_product_images');
        Schema::dropIfExists('hd_product_variants');
        Schema::dropIfExists('hd_products');
        Schema::dropIfExists('hd_attribute_options');
        Schema::dropIfExists('hd_attributes');
        Schema::dropIfExists('hd_categories');
    }

    private function seedDemoCatalog(): void
    {
        $now = now();
        $categories = [
            ['name' => 'Крафтові м’ясні вироби', 'slug' => 'craft-meat-products'],
            ['name' => 'Крафтові ковбасні вироби', 'slug' => 'craft-sausages'],
            ['name' => 'Сиров’ялені та сирокопчені', 'slug' => 'dry-cured-and-smoked'],
            ['name' => 'Сальтисони', 'slug' => 'saltison'],
            ['name' => 'Смажені ковбаси', 'slug' => 'fried-sausages'],
            ['name' => 'Подарункові бокси', 'slug' => 'gift-boxes'],
        ];

        foreach ($categories as $index => $category) {
            DB::table('hd_categories')->insert([...$category, 'sort_order' => $index + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }

        $attributes = [
            'meat' => ['name' => 'Тип м’яса', 'options' => ['Свинина', 'Яловичина', 'Курятина', 'Мікс']],
            'processing' => ['name' => 'Обробка', 'options' => ['Копчена', 'Сиров’ялена', 'Смажена', 'Варена']],
            'spiciness' => ['name' => 'Гострота', 'options' => ['Ніжна', 'Пікантна', 'Гостра']],
        ];

        foreach ($attributes as $attributeIndex => $attributeData) {
            $attributeId = DB::table('hd_attributes')->insertGetId([
                'name' => $attributeData['name'], 'slug' => $attributeIndex, 'is_filterable' => true,
                'sort_order' => array_search($attributeIndex, array_keys($attributes), true) + 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($attributeData['options'] as $optionIndex => $option) {
                DB::table('hd_attribute_options')->insert([
                    'attribute_id' => $attributeId, 'name' => $option, 'slug' => Str::slug($option),
                    'sort_order' => $optionIndex + 1, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        $categoryIds = DB::table('hd_categories')->pluck('id', 'slug');
        $demoProducts = [
            ['Домашня ковбаса', 'craft-sausages', 'Традиційна соковита ковбаса зі спеціями.', 24500, 'ember'],
            ['Краківська крафтова', 'craft-sausages', 'Щільна текстура, часник і натуральний дим.', 28500, 'ruby'],
            ['Ковбаса з перцем', 'craft-sausages', 'Пікантна ковбаса з добірним чорним перцем.', 26900, 'pepper'],
            ['Балик сиров’ялений', 'dry-cured-and-smoked', 'Делікатний балик тривалого визрівання.', 32500, 'smoke'],
            ['Шия копчена', 'dry-cured-and-smoked', 'Мармурова свинина з ароматом вільхового диму.', 31000, 'forest'],
            ['Грудинка домашня', 'craft-meat-products', 'Ніжна грудинка з рум’яною скоринкою.', 23900, 'honey'],
            ['Буженина запечена', 'craft-meat-products', 'Цільний шматок м’яса, запечений із травами.', 29500, 'sage'],
            ['Сальтисон традиційний', 'saltison', 'Класичний рецепт із часником та спеціями.', 20500, 'clay'],
            ['Ковбаса смажена', 'fried-sausages', 'Готова до подачі, рум’яна й ароматна.', 22500, 'copper'],
            ['Мисливські ковбаски', 'dry-cured-and-smoked', 'Зручний формат для дороги та закусок.', 27900, 'night'],
            ['Бокс «До свята»', 'gift-boxes', 'Добірка з п’яти фірмових делікатесів.', 129900, 'gold'],
            ['Бокс «Сімейний»', 'gift-boxes', 'Великий набір для родинного столу.', 169900, 'plum'],
        ];

        foreach ($demoProducts as $index => [$name, $categorySlug, $description, $price, $tone]) {
            $slug = Str::slug($name);
            $productId = DB::table('hd_products')->insertGetId([
                'category_id' => $categoryIds[$categorySlug], 'name' => $name, 'slug' => $slug,
                'sku_base' => 'DEMO-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'short_description' => $description, 'description' => $description.' Демонстраційний товар прототипу.',
                'composition' => 'Натуральне м’ясо, сіль, спеції.', 'storage_conditions' => 'Від 0 до +6 °C',
                'shelf_life' => 'Уточнюється виробником', 'visual_tone' => $tone,
                'is_featured' => $index < 6, 'is_active' => true, 'sort_order' => $index + 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('hd_product_variants')->insert([
                'product_id' => $productId, 'sku' => 'DEMO-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT).'-500',
                'label' => $categorySlug === 'gift-boxes' ? '1 набір' : '500 г',
                'weight_grams' => $categorySlug === 'gift-boxes' ? null : 500,
                'retail_price_minor' => $price, 'wholesale_price_minor' => (int) round($price * 0.85),
                'minimum_quantity' => 1, 'stock_quantity' => 25, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
};
