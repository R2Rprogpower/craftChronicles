<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Services;

use App\Modules\HomeDelikates\Models\CallbackRequest;
use App\Modules\HomeDelikates\Models\NotificationOutbox;
use App\Modules\HomeDelikates\Models\Order;
use Illuminate\Support\Str;

class NotificationOutboxService
{
    public function callbackCreated(CallbackRequest $callback): void
    {
        NotificationOutbox::query()->firstOrCreate(
            ['deduplication_key' => "callback.created:{$callback->id}:admin"],
            [
                'event_id' => (string) Str::uuid(),
                'event_type' => 'callback.created',
                'callback_request_id' => $callback->id,
                'audience' => 'admin',
                'channel' => 'telegram',
                'template' => 'admin.callback-created.v1',
                'payload' => [
                    'callback_public_id' => $callback->public_id,
                    'name' => $callback->name,
                    'wants_call' => $callback->wants_call,
                    'channel' => $callback->communication_channel,
                ],
                'status' => 'pending',
                'available_at' => now(),
            ]
        );
    }

    public function orderCreated(Order $order): void
    {
        $payload = [
            'order_public_id' => $order->public_id,
            'customer_name' => $order->customer_name,
            'total_minor' => $order->subtotal_minor,
            'currency' => $order->currency,
        ];

        $this->enqueue(
            order: $order,
            eventType: 'order.created',
            audience: 'customer',
            channel: $order->communication_channel,
            recipient: $order->communication_recipient,
            template: 'customer.order-created.v1',
            payload: $payload,
            suffix: 'customer',
        );

        $this->enqueue(
            order: $order,
            eventType: 'order.created',
            audience: 'admin',
            channel: 'telegram',
            recipient: null,
            template: 'admin.order-created.v1',
            payload: $payload,
            suffix: 'admin',
        );
    }

    public function orderNeedsAttention(Order $order, string $reason): void
    {
        $this->enqueue(
            order: $order,
            eventType: 'order.attention_required',
            audience: 'admin',
            channel: 'telegram',
            recipient: null,
            template: 'admin.order-attention-required.v1',
            payload: [
                'order_public_id' => $order->public_id,
                'reason' => $reason,
            ],
            suffix: 'admin:'.$reason,
        );
    }

    /** @param array<string, mixed> $payload */
    private function enqueue(
        Order $order,
        string $eventType,
        string $audience,
        string $channel,
        ?string $recipient,
        string $template,
        array $payload,
        string $suffix,
    ): void {
        NotificationOutbox::query()->firstOrCreate(
            ['deduplication_key' => "{$eventType}:{$order->id}:{$suffix}"],
            [
                'event_id' => (string) Str::uuid(),
                'event_type' => $eventType,
                'order_id' => $order->id,
                'audience' => $audience,
                'channel' => $channel,
                'recipient' => $recipient,
                'template' => $template,
                'payload' => $payload,
                'status' => 'pending',
                'available_at' => now(),
            ]
        );
    }
}
