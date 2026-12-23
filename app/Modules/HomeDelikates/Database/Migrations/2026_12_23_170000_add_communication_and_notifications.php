<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hd_orders', function (Blueprint $table): void {
            $table->string('communication_channel', 24)->default('sms')->after('email')->index();
            $table->string('communication_recipient', 180)->nullable()->after('communication_channel');
            $table->string('communication_fallback', 24)->nullable()->after('communication_recipient');
        });

        Schema::create('hd_notification_channels', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('channel', 24)->index();
            $table->string('audience', 24)->index();
            $table->string('display_name', 120);
            $table->boolean('enabled')->default(false)->index();
            $table->string('public_identifier', 180)->nullable();
            $table->string('destination_id', 180)->nullable();
            $table->string('secret_name', 120)->nullable();
            $table->json('event_types')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::create('hd_callback_requests', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('name', 140);
            $table->boolean('wants_call')->default(true)->index();
            $table->string('callback_phone', 40)->nullable();
            $table->string('communication_channel', 24)->index();
            $table->string('communication_recipient', 180);
            $table->string('status', 24)->default('new')->index();
            $table->timestamps();
        });

        Schema::create('hd_notification_outbox', function (Blueprint $table): void {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->string('event_type', 100)->index();
            $table->foreignId('order_id')->nullable()->constrained('hd_orders')->nullOnDelete();
            $table->foreignId('callback_request_id')->nullable()->constrained('hd_callback_requests')->nullOnDelete();
            $table->string('audience', 24)->index();
            $table->string('channel', 24)->index();
            $table->string('recipient', 180)->nullable();
            $table->string('template', 100);
            $table->json('payload');
            $table->string('deduplication_key', 180)->unique();
            $table->string('status', 24)->default('pending')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('available_at')->nullable()->index();
            $table->timestamp('processed_at')->nullable();
            $table->string('provider_message_id', 180)->nullable();
            $table->string('last_error_code', 120)->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('hd_notification_channels')->insert([
            [
                'key' => 'telegram_admin',
                'channel' => 'telegram',
                'audience' => 'admin',
                'display_name' => 'Telegram-група команди',
                'enabled' => false,
                'secret_name' => 'HOME_DELIKATES_TELEGRAM_BOT_TOKEN',
                'event_types' => json_encode(['order.created', 'callback.created', 'order.attention_required', 'payment.failed', 'notification.failed', 'claim.created'], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'telegram_customer',
                'channel' => 'telegram',
                'audience' => 'customer',
                'display_name' => 'Telegram покупців',
                'enabled' => false,
                'secret_name' => 'HOME_DELIKATES_TELEGRAM_BOT_TOKEN',
                'event_types' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'sms_customer',
                'channel' => 'sms',
                'audience' => 'customer',
                'display_name' => 'SMS покупців',
                'enabled' => false,
                'secret_name' => 'HOME_DELIKATES_SMS_API_TOKEN',
                'event_types' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'email_customer',
                'channel' => 'email',
                'audience' => 'customer',
                'display_name' => 'Email покупців',
                'enabled' => false,
                'secret_name' => null,
                'event_types' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'whatsapp_customer',
                'channel' => 'whatsapp',
                'audience' => 'customer',
                'display_name' => 'WhatsApp покупців',
                'enabled' => false,
                'secret_name' => 'HOME_DELIKATES_WHATSAPP_API_TOKEN',
                'event_types' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'viber_customer',
                'channel' => 'viber',
                'audience' => 'customer',
                'display_name' => 'Viber покупців',
                'enabled' => false,
                'secret_name' => 'HOME_DELIKATES_VIBER_API_TOKEN',
                'event_types' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('hd_notification_outbox');
        Schema::dropIfExists('hd_callback_requests');
        Schema::dropIfExists('hd_notification_channels');

        Schema::table('hd_orders', function (Blueprint $table): void {
            $table->dropColumn(['communication_channel', 'communication_recipient', 'communication_fallback']);
        });
    }
};
