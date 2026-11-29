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
            $table->uuid('upload_token')->nullable()->unique()->after('biography_answer_id');
        });
    }

    public function down(): void
    {
        Schema::table('biography_attachments', function (Blueprint $table): void {
            $table->dropUnique(['upload_token']);
            $table->dropColumn('upload_token');
        });
    }
};
