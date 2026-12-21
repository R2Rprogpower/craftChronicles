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
 * @property bool $is_active
 * @property-read Product $product
 */
class ProductVariant extends Model
{
    protected $table = 'hd_product_variants';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
