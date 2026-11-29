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
            $table->longText('transcript')->nullable()->after('caption');
            $table->string('transcript_language', 12)->nullable()->after('transcript');
            $table->string('transcript_status', 20)->default('none')->after('transcript_language');
        });
    }

    public function down(): void
    {
        Schema::table('biography_attachments', function (Blueprint $table): void {
            $table->dropColumn(['transcript', 'transcript_language', 'transcript_status']);
        });
    }
};
