<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biography_attachments', function (Blueprint $table): void {
            $table->char('sha256', 64)->nullable()->after('size');
        });
    }

    public function down(): void
    {
        Schema::table('biography_attachments', function (Blueprint $table): void {
            $table->dropColumn('sha256');
        });
    }
};
