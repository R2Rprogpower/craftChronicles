<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biography_upload_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('upload_token')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('biography_answer_id')->constrained('biography_answers')->cascadeOnDelete();
            $table->foreignId('biography_attachment_id')->nullable()->constrained('biography_attachments')->nullOnDelete();
            $table->string('original_name', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size');
            $table->unsignedSmallInteger('total_chunks');
            $table->json('received_chunks');
            $table->char('expected_sha256', 64)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biography_upload_sessions');
    }
};
