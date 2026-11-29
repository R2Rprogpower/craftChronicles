<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_life_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('event_type', 40)->default('other');
            $table->date('occurred_on')->nullable();
            $table->unsignedSmallInteger('occurred_year')->nullable();
            $table->string('date_precision', 20)->default('unknown');
            $table->string('place', 180)->nullable();
            $table->text('description')->nullable();
            $table->string('confidence', 20)->default('uncertain');
            $table->timestamps();
            $table->index(['user_id', 'occurred_year']);
        });

        Schema::create('family_life_event_people', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('family_life_event_id')->constrained('family_life_events')->cascadeOnDelete();
            $table->foreignId('family_person_id')->constrained('family_people')->cascadeOnDelete();
            $table->string('role', 80)->nullable();
            $table->timestamps();
            $table->unique(['family_life_event_id', 'family_person_id']);
        });

        Schema::create('family_claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_person_id')->constrained('family_people')->cascadeOnDelete();
            $table->foreignId('author_person_id')->nullable()->constrained('family_people')->nullOnDelete();
            $table->foreignId('family_life_event_id')->nullable()->constrained('family_life_events')->nullOnDelete();
            $table->string('topic', 180);
            $table->text('statement');
            $table->string('source_type', 30)->default('testimony');
            $table->string('source_reference', 500)->nullable();
            $table->string('confidence', 20)->default('uncertain');
            $table->string('status', 20)->default('unverified');
            $table->timestamps();
            $table->index(['subject_person_id', 'topic']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('family_life_event_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('family_life_event_id')->constrained('family_life_events')->cascadeOnDelete();
            $table->foreignId('biography_attachment_id')->constrained('biography_attachments')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['family_life_event_id', 'biography_attachment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_life_event_attachments');
        Schema::dropIfExists('family_claims');
        Schema::dropIfExists('family_life_event_people');
        Schema::dropIfExists('family_life_events');
    }
};
