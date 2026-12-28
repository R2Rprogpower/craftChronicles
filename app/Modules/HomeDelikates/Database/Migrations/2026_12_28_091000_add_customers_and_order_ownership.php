<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hd_customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 140);
            $table->string('phone', 40)->unique();
            $table->string('email', 180)->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->boolean('cod_restricted')->default(false)->index();
            $table->string('cod_restriction_reason', 240)->nullable();
            $table->string('preferred_channel', 24)->nullable();
            $table->timestamps();
        });
        Schema::table('hd_orders', function (Blueprint $table): void {
            $table->foreignId('customer_id')->nullable()->after('payment_status')->constrained('hd_customers')->nullOnDelete();
        });

        DB::table('hd_orders')->orderBy('id')->each(function (object $order): void {
            $phone = $this->normalizePhone((string) $order->phone);
            $customerId = DB::table('hd_customers')->where('phone', $phone)->value('id');
            if ($customerId === null) {
                $customerId = DB::table('hd_customers')->insertGetId([
                    'name' => $order->customer_name,
                    'phone' => $phone,
                    'email' => $order->email,
                    'preferred_channel' => $order->communication_channel,
                    'created_at' => $order->created_at,
                    'updated_at' => $order->updated_at,
                ]);
            }
            DB::table('hd_orders')->where('id', $order->id)->update(['customer_id' => $customerId, 'phone' => $phone]);
        });
    }

    public function down(): void
    {
        Schema::table('hd_orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('customer_id');
        });
        Schema::dropIfExists('hd_customers');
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

        return $phone;
    }
};
