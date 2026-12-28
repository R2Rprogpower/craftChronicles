<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $variant_id
 * @property int|null $desired_weight_grams
 * @property int|null $actual_weight_grams
 * @property int|null $minimum_weight_grams
 * @property int|null $maximum_weight_grams
 * @property string $product_name
 * @property int|null $price_per_100g_minor
 * @property int $quantity
 * @property int $unit_price_minor
 */
class OrderItem extends Model
{
    protected $table = 'hd_order_items';

    protected $guarded = [];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
