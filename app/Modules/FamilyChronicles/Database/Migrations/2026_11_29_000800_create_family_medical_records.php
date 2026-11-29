<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_medical_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('family_person_id')->constrained('family_people')->cascadeOnDelete();
            $table->string('category', 32);
            $table->string('title', 180);
            $table->text('details')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('status', 24)->default('historical');
            $table->string('visibility', 16)->default('private');
            $table->string('source_reference', 500)->nullable();
            $table->string('confidence', 24)->default('uncertain');
            $table->timestamps();
            $table->index(['family_person_id', 'category']);
            $table->index(['user_id', 'visibility']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_medical_records');
    }
};
