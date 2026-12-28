<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Services;

use App\Modules\HomeDelikates\Models\Customer;
use App\Modules\HomeDelikates\Models\InventoryMovement;
use App\Modules\HomeDelikates\Models\Order;
use App\Modules\HomeDelikates\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflowService
{
    public function __construct(private readonly NotificationOutboxService $notificationOutbox) {}

    /**
     * @param  array<string, mixed>  $customer
     * @param  list<array{variant_id: int, desired_weight_grams?: int, quantity?: int}>  $items
     */
    public function create(array $customer, array $items): Order
    {
        return DB::transaction(function () use ($customer, $items): Order {
            $idempotentCustomerPayload = $customer;
            unset($idempotentCustomerPayload['public_id'], $idempotentCustomerPayload['idempotency_key']);
            ksort($idempotentCustomerPayload);
            $idempotencyHash = hash('sha256', json_encode([
                'customer' => $idempotentCustomerPayload,
                'items' => $items,
            ], JSON_THROW_ON_ERROR));
            $existing = Order::query()->where('idempotency_key', $customer['idempotency_key'])->first();
            if ($existing !== null) {
                if (! hash_equals((string) $existing->idempotency_hash, $idempotencyHash)) {
                    throw ValidationException::withMessages(['idempotency_key' => 'Цей ключ уже використано для іншого складу замовлення.']);
                }

                return $existing;
            }

            /** @var Collection<int, ProductVariant> $variants */
            $variants = ProductVariant::query()
                ->with('product:id,name,is_active,deleted_at')
                ->whereIn('id', array_column($items, 'variant_id'))
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($variants->count() !== count($items)) {
                throw ValidationException::withMessages(['items' => 'Один із товарів уже недоступний.']);
            }

            $estimatedTotal = 0;
            foreach ($items as $index => $item) {
                $variant = $variants[$item['variant_id']];
                $estimatedTotal += $this->validateAndPrice($variant, $item, $index);
            }

            if ($estimatedTotal < (int) config('home-delikates.minimum_order_minor', 30000)) {
                throw ValidationException::withMessages(['items' => 'Мінімальна орієнтовна сума замовлення — 300 ₴.']);
            }

            $normalizedPhone = $this->normalizePhone((string) $customer['phone']);
            $customerRecord = Customer::query()->firstOrCreate(
                ['phone' => $normalizedPhone],
                [
                    'name' => $customer['customer_name'],
                    'email' => $customer['email'] ?? null,
                    'preferred_channel' => $customer['communication_channel'],
                ],
            );
            if (($customer['payment_method'] ?? 'cod') === 'cod' && $customerRecord->cod_restricted) {
                throw ValidationException::withMessages(['payment_method' => 'Накладений платіж недоступний для цього номера. Оберіть платіжне посилання.']);
            }
            $customerRecord->update([
                'name' => $customer['customer_name'],
                'email' => $customer['email'] ?? $customerRecord->email,
                'preferred_channel' => $customer['communication_channel'],
            ]);

            $order = Order::query()->create([
                ...$customer,
                'idempotency_hash' => $idempotencyHash,
                'customer_id' => $customerRecord->id,
                'phone' => $normalizedPhone,
                'subtotal_minor' => $estimatedTotal,
                'estimated_total_minor' => $estimatedTotal,
                'status' => 'awaiting_confirmation',
                'fulfillment_status' => 'reserved',
                'reservation_status' => 'active',
            ]);

            foreach ($items as $item) {
                $variant = $variants[$item['variant_id']];
                $desired = $variant->sold_by_weight ? (int) ($item['desired_weight_grams'] ?? 0) : null;
                $quantity = $variant->sold_by_weight ? 1 : (int) ($item['quantity'] ?? 0);
                $estimatedLine = $variant->sold_by_weight
                    ? $this->priceForWeight($variant, (int) $desired)
                    : (int) $variant->retail_price_minor * $quantity;
                $variant->update($variant->sold_by_weight
                    ? ['reserved_grams' => (int) $variant->reserved_grams + (int) $desired]
                    : ['reserved_quantity' => (int) $variant->reserved_quantity + $quantity]);
                $order->items()->create([
                    'variant_id' => $variant->id,
                    'sku' => $variant->sku,
                    'product_name' => $variant->product->name,
                    'variant_label' => $variant->sold_by_weight ? $desired.' г' : $variant->label,
                    'unit_price_minor' => $variant->sold_by_weight ? (int) $variant->price_per_100g_minor : (int) $variant->retail_price_minor,
                    'price_per_100g_minor' => $variant->sold_by_weight ? (int) $variant->price_per_100g_minor : null,
                    'quantity' => $quantity,
                    'desired_weight_grams' => $desired,
                    'minimum_weight_grams' => $variant->sold_by_weight ? (int) floor($desired * 0.8) : $desired,
                    'maximum_weight_grams' => $variant->sold_by_weight ? (int) ceil($desired * 1.2) : $desired,
                    'line_total_minor' => $estimatedLine,
                    'estimated_line_total_minor' => $estimatedLine,
                ]);
                InventoryMovement::query()->create([
                    'variant_id' => $variant->id,
                    'order_id' => $order->id,
                    'type' => 'reservation_created',
                    'reserved_delta_grams' => $variant->sold_by_weight ? (int) $desired : 0,
                    'reserved_delta_quantity' => $variant->sold_by_weight ? 0 : $quantity,
                    'reason' => 'Резерв під час створення замовлення',
                    'actor' => 'storefront',
                    'deduplication_key' => 'order:'.$order->id.':variant:'.$variant->id.':reserve',
                ]);
            }

            $order->events()->create([
                'event_type' => 'order.created',
                'actor' => 'storefront',
                'new_values' => ['estimated_total_minor' => $estimatedTotal, 'reservation_status' => 'active'],
            ]);
            $this->notificationOutbox->orderCreated($order);

            return $order;
        }, 3);
    }

    public function releaseReservation(Order $order, string $actor, string $reason): void
    {
        DB::transaction(function () use ($order, $actor, $reason): void {
            $locked = $this->lockedOrder($order->id);
            if ($locked->reservation_status !== 'active') {
                return;
            }
            $locked->load('items');
            foreach ($locked->items as $item) {
                if ($item->variant_id === null) {
                    continue;
                }
                $variant = $this->lockedVariant($item->variant_id);
                $releaseGrams = $variant->sold_by_weight ? min((int) $variant->reserved_grams, (int) $item->desired_weight_grams) : 0;
                $releaseQuantity = $variant->sold_by_weight ? 0 : min((int) $variant->reserved_quantity, (int) $item->quantity);
                $variant->update($variant->sold_by_weight
                    ? ['reserved_grams' => (int) $variant->reserved_grams - $releaseGrams]
                    : ['reserved_quantity' => (int) $variant->reserved_quantity - $releaseQuantity]);
                InventoryMovement::query()->firstOrCreate([
                    'deduplication_key' => 'order:'.$locked->id.':variant:'.$variant->id.':release',
                ], [
                    'variant_id' => $variant->id,
                    'order_id' => $locked->id,
                    'type' => 'reservation_released',
                    'reserved_delta_grams' => -$releaseGrams,
                    'reserved_delta_quantity' => -$releaseQuantity,
                    'reason' => $reason,
                    'actor' => $actor,
                ]);
            }
            $locked->update(['reservation_status' => 'released']);
            $locked->events()->create([
                'event_type' => 'reservation.released',
                'actor' => $actor,
                'old_values' => ['reservation_status' => 'active'],
                'new_values' => ['reservation_status' => 'released'],
                'reason' => $reason,
            ]);
        }, 3);
    }

    /**
     * @param  array<int, array{actual_weight_grams: int, exception_resolution: string|null, manager_note: string|null}>  $measurements
     */
    public function finalizeWeights(Order $order, array $measurements, string $actor): Order
    {
        return DB::transaction(function () use ($order, $measurements, $actor): Order {
            $locked = $this->lockedOrder($order->id);
            if ($locked->fulfillment_status === 'weighed') {
                throw ValidationException::withMessages(['order' => 'Фактичну вагу вже зафіксовано. Для виправлення використайте аудитоване коригування залишків.']);
            }
            $locked->load('items');

            foreach ($locked->items as $item) {
                if ($item->desired_weight_grams === null) {
                    continue;
                }
                $measurement = $measurements[$item->id] ?? null;
                if ($measurement === null) {
                    throw ValidationException::withMessages(['items' => 'Укажіть фактичну вагу для кожної позиції.']);
                }
                $resolution = $measurement['exception_resolution'];
                if (! in_array($resolution, ['hold', 'customer_unreachable'], true)) {
                    continue;
                }
                if (blank($measurement['manager_note'])) {
                    throw ValidationException::withMessages([
                        'items.'.$item->id => 'Для hold або «не дозвонились» обов’язково вкажіть причину й наступну дію.',
                    ]);
                }
                $item->update([
                    'exception_resolution' => $resolution,
                    'manager_note' => $measurement['manager_note'],
                    'fulfillment_status' => 'on_hold',
                ]);
                $locked->update([
                    'fulfillment_status' => 'on_hold',
                    'attention_reason' => $resolution,
                ]);
                $locked->events()->create([
                    'event_type' => $resolution === 'customer_unreachable' ? 'order.customer_unreachable' : 'order.on_hold',
                    'actor' => $actor,
                    'new_values' => ['fulfillment_status' => 'on_hold', 'attention_reason' => $resolution],
                    'reason' => $measurement['manager_note'],
                ]);
                $this->notificationOutbox->orderNeedsAttention($locked, $resolution);

                /** @var Order $held */
                $held = $locked->fresh(['items', 'events']);

                return $held;
            }

            $finalTotal = 0;

            foreach ($locked->items as $item) {
                if ($item->desired_weight_grams === null) {
                    $variant = $item->variant_id === null ? null : $this->lockedVariant($item->variant_id);
                    if ($variant !== null) {
                        $quantity = (int) $item->quantity;
                        if ($variant->stock_quantity !== null && (int) $variant->stock_quantity < $quantity) {
                            throw ValidationException::withMessages(['items.'.$item->id => 'Недостатньо штучного залишку.']);
                        }
                        $reservedRelease = min((int) $variant->reserved_quantity, $quantity);
                        $variant->update([
                            'stock_quantity' => $variant->stock_quantity === null ? null : (int) $variant->stock_quantity - $quantity,
                            'reserved_quantity' => (int) $variant->reserved_quantity - $reservedRelease,
                        ]);
                        InventoryMovement::query()->create([
                            'variant_id' => $variant->id,
                            'order_id' => $locked->id,
                            'type' => 'order_fulfilled',
                            'stock_delta_quantity' => -$quantity,
                            'reserved_delta_quantity' => -$reservedRelease,
                            'reason' => 'Комплектація штучного товару',
                            'actor' => $actor,
                            'deduplication_key' => 'order:'.$locked->id.':item:'.$item->id.':fulfilled',
                        ]);
                    }
                    $lineTotal = (int) $item->unit_price_minor * (int) $item->quantity;
                    $item->update([
                        'final_line_total_minor' => $lineTotal,
                        'line_total_minor' => $lineTotal,
                        'fulfillment_status' => 'fulfilled',
                    ]);
                    $finalTotal += $lineTotal;

                    continue;
                }
                $measurement = $measurements[$item->id] ?? null;
                if ($measurement === null) {
                    throw ValidationException::withMessages(['items' => 'Укажіть фактичну вагу для кожної позиції.']);
                }
                $actual = $measurement['actual_weight_grams'];
                $resolution = $measurement['exception_resolution'];
                $outsideTolerance = $actual < (int) $item->minimum_weight_grams || $actual > (int) $item->maximum_weight_grams;
                if ($outsideTolerance && ! in_array($resolution, ['customer_approved', 'replaced', 'removed'], true)) {
                    throw ValidationException::withMessages([
                        'items.'.$item->id => 'Відхилення більше 20% потребує рішення клієнта, заміни або видалення.',
                    ]);
                }
                if ($resolution === 'removed') {
                    $actual = 0;
                }

                $variant = $item->variant_id === null ? null : $this->lockedVariant($item->variant_id);
                if ($variant !== null) {
                    if ($variant->stock_grams !== null && (int) $variant->stock_grams < $actual) {
                        throw ValidationException::withMessages(['items.'.$item->id => 'Фактична вага перевищує складський залишок.']);
                    }
                    $reservedRelease = min((int) $variant->reserved_grams, (int) $item->desired_weight_grams);
                    $variant->update([
                        'stock_grams' => $variant->stock_grams === null ? null : (int) $variant->stock_grams - $actual,
                        'reserved_grams' => (int) $variant->reserved_grams - $reservedRelease,
                    ]);
                    InventoryMovement::query()->create([
                        'variant_id' => $variant->id,
                        'order_id' => $locked->id,
                        'type' => 'order_fulfilled',
                        'stock_delta_grams' => -$actual,
                        'reserved_delta_grams' => -$reservedRelease,
                        'reason' => $resolution === null ? 'Фактичне зважування' : 'Фактичне зважування: '.$resolution,
                        'actor' => $actor,
                        'deduplication_key' => 'order:'.$locked->id.':item:'.$item->id.':weighed',
                    ]);
                }

                $lineTotal = (int) round(((int) $item->price_per_100g_minor * $actual) / 100);
                $item->update([
                    'actual_weight_grams' => $actual,
                    'final_line_total_minor' => $lineTotal,
                    'line_total_minor' => $lineTotal,
                    'fulfillment_status' => $resolution === 'removed' ? 'removed' : 'weighed',
                    'exception_resolution' => $resolution,
                    'manager_note' => $measurement['manager_note'],
                ]);
                $finalTotal += $lineTotal;
            }

            $old = [
                'fulfillment_status' => $locked->fulfillment_status,
                'reservation_status' => $locked->reservation_status,
                'final_total_minor' => $locked->final_total_minor,
            ];
            $locked->update([
                'subtotal_minor' => $finalTotal,
                'final_total_minor' => $finalTotal,
                'fulfillment_status' => 'weighed',
                'reservation_status' => 'consumed',
                'status' => 'ready_to_ship',
                'payment_status' => $locked->payment_method === 'manual_payment_link' ? 'pending' : 'not_required',
                'attention_reason' => null,
            ]);
            $locked->events()->create([
                'event_type' => 'order.weighed',
                'actor' => $actor,
                'old_values' => $old,
                'new_values' => [
                    'fulfillment_status' => 'weighed',
                    'reservation_status' => 'consumed',
                    'final_total_minor' => $finalTotal,
                ],
            ]);

            /** @var Order $refreshed */
            $refreshed = $locked->fresh(['items', 'events']);

            return $refreshed;
        }, 3);
    }

    public function adjustInventory(ProductVariant $variant, int $newStockGrams, string $actor, string $reason): void
    {
        DB::transaction(function () use ($variant, $newStockGrams, $actor, $reason): void {
            $locked = $this->lockedVariant($variant->id);
            if ($newStockGrams < (int) $locked->reserved_grams) {
                throw ValidationException::withMessages(['stock_grams' => 'Залишок не може бути меншим за активний резерв.']);
            }
            $old = (int) ($locked->stock_grams ?? 0);
            $locked->update(['stock_grams' => $newStockGrams]);
            InventoryMovement::query()->create([
                'variant_id' => $locked->id,
                'type' => 'manual_adjustment',
                'stock_delta_grams' => $newStockGrams - $old,
                'reason' => $reason,
                'actor' => $actor,
                'deduplication_key' => 'manual:'.$locked->id.':'.bin2hex(random_bytes(12)),
                'metadata' => ['old_stock_grams' => $old, 'new_stock_grams' => $newStockGrams],
            ]);
        }, 3);
    }

    private function validateRequestedWeight(ProductVariant $variant, int $grams, int $index): void
    {
        $minimum = (int) $variant->minimum_order_grams;
        $step = max(1, (int) $variant->weight_step_grams);
        if ($grams < $minimum || (($grams - $minimum) % $step) !== 0) {
            throw ValidationException::withMessages([
                "items.{$index}.desired_weight_grams" => "Оберіть вагу від {$minimum} г із кроком {$step} г.",
            ]);
        }
        if ($variant->stock_grams !== null && ((int) $variant->stock_grams - (int) $variant->reserved_grams) < $grams) {
            throw ValidationException::withMessages([
                "items.{$index}.desired_weight_grams" => 'Недостатньо доступного залишку для обраної ваги.',
            ]);
        }
    }

    /** @param array{variant_id: int, desired_weight_grams?: int, quantity?: int} $item */
    private function validateAndPrice(ProductVariant $variant, array $item, int $index): int
    {
        if ($variant->sold_by_weight) {
            $grams = (int) ($item['desired_weight_grams'] ?? 0);
            $this->validateRequestedWeight($variant, $grams, $index);

            return $this->priceForWeight($variant, $grams);
        }

        $quantity = (int) ($item['quantity'] ?? 0);
        $minimum = max(1, (int) $variant->minimum_quantity);
        if ($quantity < $minimum) {
            throw ValidationException::withMessages(["items.{$index}.quantity" => "Мінімальна кількість — {$minimum} шт."]);
        }
        if ($variant->stock_quantity !== null && $variant->available_quantity < $quantity) {
            throw ValidationException::withMessages(["items.{$index}.quantity" => 'Недостатньо доступного штучного залишку.']);
        }

        return (int) $variant->retail_price_minor * $quantity;
    }

    private function priceForWeight(ProductVariant $variant, int $grams): int
    {
        return (int) round(((int) $variant->price_per_100g_minor * $grams) / 100);
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            return '+38'.$digits;
        }
        if (strlen($digits) === 12 && str_starts_with($digits, '380')) {
            return '+'.$digits;
        }

        throw ValidationException::withMessages(['phone' => 'Укажіть український номер у форматі +380XXXXXXXXX.']);
    }

    private function lockedOrder(int $id): Order
    {
        DB::table('hd_orders')->where('id', $id)->lockForUpdate()->first();

        return Order::query()->findOrFail($id);
    }

    private function lockedVariant(int $id): ProductVariant
    {
        DB::table('hd_product_variants')->where('id', $id)->lockForUpdate()->first();
        $variant = ProductVariant::query()->find($id);
        if ($variant === null) {
            throw ValidationException::withMessages(['variant' => 'Товар більше не доступний.']);
        }

        return $variant;
    }
}
