<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
 * @property int $estimated_total_minor
 * @property int|null $final_total_minor
 * @property string $reservation_status
 * @property string $fulfillment_status
 * @property string $phone
 * @property string $payment_method
 * @property string|null $idempotency_hash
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

    /** @return HasMany<OrderEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class);
    }

    /** @return HasMany<InventoryMovement, $this> */
    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
