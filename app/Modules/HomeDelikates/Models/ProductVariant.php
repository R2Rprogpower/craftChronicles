<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property string $sku
 * @property string $label
 * @property int|null $weight_grams
 * @property int $retail_price_minor
 * @property int|null $wholesale_price_minor
 * @property int|null $stock_quantity
 * @property int $minimum_quantity
 * @property bool $sold_by_weight
 * @property int|null $price_per_100g_minor
 * @property int $minimum_order_grams
 * @property int $weight_step_grams
 * @property int|null $stock_grams
 * @property int $reserved_grams
 * @property int $reserved_quantity
 * @property-read int|null $available_grams
 * @property-read int|null $available_quantity
 * @property bool $is_active
 * @property-read Product $product
 */
class ProductVariant extends Model
{
    protected $table = 'hd_product_variants';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sold_by_weight' => 'boolean'];
    }

    public function getAvailableGramsAttribute(): ?int
    {
        return $this->stock_grams === null ? null : max(0, $this->stock_grams - $this->reserved_grams);
    }

    public function getAvailableQuantityAttribute(): ?int
    {
        return $this->stock_quantity === null ? null : max(0, $this->stock_quantity - $this->reserved_quantity);
    }

    public function getSaleModeAttribute(): string
    {
        return $this->sold_by_weight ? 'measured' : 'fixed';
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
