<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hd_product_variants', function (Blueprint $table): void {
            $table->boolean('sold_by_weight')->default(true)->after('weight_grams')->index();
            $table->unsignedBigInteger('price_per_100g_minor')->nullable()->after('retail_price_minor');
            $table->unsignedInteger('minimum_order_grams')->default(300)->after('stock_quantity');
            $table->unsignedInteger('weight_step_grams')->default(100)->after('minimum_order_grams');
            $table->unsignedInteger('stock_grams')->nullable()->after('weight_step_grams');
            $table->unsignedInteger('reserved_grams')->default(0)->after('stock_grams');
            $table->unsignedInteger('reserved_quantity')->default(0)->after('reserved_grams');
        });

        DB::table('hd_product_variants')->orderBy('id')->each(function (object $variant): void {
            $soldByWeight = $variant->weight_grams !== null;
            $pricePer100g = $soldByWeight
                ? (int) round(((int) $variant->retail_price_minor * 100) / max(1, (int) $variant->weight_grams))
                : (int) $variant->retail_price_minor;
            DB::table('hd_product_variants')->where('id', $variant->id)->update([
                'sold_by_weight' => $soldByWeight,
                'price_per_100g_minor' => $pricePer100g,
                'minimum_order_grams' => $soldByWeight ? 300 : 1,
                'weight_step_grams' => $soldByWeight ? 100 : 1,
                'stock_grams' => $soldByWeight && $variant->stock_quantity !== null
                    ? (int) $variant->stock_quantity * (int) $variant->weight_grams
                    : null,
            ]);
        });

        Schema::table('hd_orders', function (Blueprint $table): void {
            $table->uuid('idempotency_key')->nullable()->unique()->after('public_id');
            $table->string('idempotency_hash', 64)->nullable()->after('idempotency_key');
            $table->unsignedBigInteger('estimated_total_minor')->default(0)->after('subtotal_minor');
            $table->unsignedBigInteger('final_total_minor')->nullable()->after('estimated_total_minor');
            $table->string('fulfillment_status', 40)->default('reserved')->after('status')->index();
            $table->string('delivery_method', 24)->default('nova_poshta_warehouse')->after('warehouse');
            $table->string('tracking_number', 80)->nullable()->after('delivery_method');
            $table->string('payment_method', 24)->default('cod')->after('payment_status');
            $table->string('payment_link', 1000)->nullable()->after('payment_method');
            $table->string('reservation_status', 24)->default('active')->after('fulfillment_status')->index();
            $table->string('attention_reason', 120)->nullable()->after('reservation_status')->index();
        });
        DB::table('hd_orders')->update(['estimated_total_minor' => DB::raw('subtotal_minor')]);

        Schema::table('hd_order_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('price_per_100g_minor')->nullable()->after('unit_price_minor');
            $table->unsignedInteger('desired_weight_grams')->nullable()->after('quantity');
            $table->unsignedInteger('minimum_weight_grams')->nullable()->after('desired_weight_grams');
            $table->unsignedInteger('maximum_weight_grams')->nullable()->after('minimum_weight_grams');
            $table->unsignedInteger('actual_weight_grams')->nullable()->after('maximum_weight_grams');
            $table->unsignedBigInteger('estimated_line_total_minor')->default(0)->after('line_total_minor');
            $table->unsignedBigInteger('final_line_total_minor')->nullable()->after('estimated_line_total_minor');
            $table->string('fulfillment_status', 32)->default('reserved')->after('final_line_total_minor')->index();
            $table->string('exception_resolution', 32)->nullable()->after('fulfillment_status');
            $table->text('manager_note')->nullable()->after('exception_resolution');
        });
        DB::table('hd_order_items')->update(['estimated_line_total_minor' => DB::raw('line_total_minor')]);

        Schema::create('hd_inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('variant_id')->constrained('hd_product_variants')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('hd_orders')->nullOnDelete();
            $table->string('type', 32)->index();
            $table->integer('stock_delta_grams')->default(0);
            $table->integer('reserved_delta_grams')->default(0);
            $table->integer('stock_delta_quantity')->default(0);
            $table->integer('reserved_delta_quantity')->default(0);
            $table->string('reason', 240);
            $table->string('actor', 120)->nullable();
            $table->string('deduplication_key', 180)->unique();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('hd_order_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('hd_orders')->cascadeOnDelete();
            $table->string('event_type', 80)->index();
            $table->string('actor', 120)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hd_order_events');
        Schema::dropIfExists('hd_inventory_movements');
        Schema::table('hd_order_items', function (Blueprint $table): void {
            $table->dropColumn([
                'price_per_100g_minor', 'desired_weight_grams', 'minimum_weight_grams',
                'maximum_weight_grams', 'actual_weight_grams', 'estimated_line_total_minor',
                'final_line_total_minor', 'fulfillment_status', 'exception_resolution', 'manager_note',
            ]);
        });
        Schema::table('hd_orders', function (Blueprint $table): void {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn([
                'idempotency_key', 'idempotency_hash', 'estimated_total_minor', 'final_total_minor', 'fulfillment_status',
                'delivery_method', 'tracking_number', 'payment_method', 'payment_link', 'reservation_status', 'attention_reason',
            ]);
        });
        Schema::table('hd_product_variants', function (Blueprint $table): void {
            $table->dropColumn([
                'sold_by_weight', 'price_per_100g_minor', 'minimum_order_grams',
                'weight_step_grams', 'stock_grams', 'reserved_grams',
                'reserved_quantity',
            ]);
        });
    }
};
