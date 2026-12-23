<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $public_id
 * @property string $status
 * @property string $payment_status
 * @property string $communication_channel
 * @property string|null $communication_recipient
 * @property string|null $communication_fallback
 * @property string $customer_name
 * @property string $currency
 * @property int $subtotal_minor
 * @property-read \Illuminate\Database\Eloquent\Collection<int, OrderItem> $items
 */
class Order extends Model
{
    protected $table = 'hd_orders';

    protected $guarded = [];

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<NotificationOutbox, $this> */
    public function notifications(): HasMany
    {
        return $this->hasMany(NotificationOutbox::class);
    }
}
