<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_relationships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('family_person_id')->constrained('family_people')->cascadeOnDelete();
            $table->foreignId('related_person_id')->constrained('family_people')->cascadeOnDelete();
            $table->string('pair_key', 80);
            $table->string('relationship', 40);
            $table->string('inverse_relationship', 40);
            $table->string('notes', 1000)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'pair_key']);
            $table->index(['family_person_id', 'relationship']);
            $table->index(['related_person_id', 'inverse_relationship']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_relationships');
    }
};
