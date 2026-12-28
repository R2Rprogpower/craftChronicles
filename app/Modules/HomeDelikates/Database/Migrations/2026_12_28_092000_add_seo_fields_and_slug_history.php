<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hd_products', function (Blueprint $table): void {
            $table->string('meta_title', 180)->nullable()->after('description');
            $table->string('meta_description', 320)->nullable()->after('meta_title');
        });
        Schema::table('hd_categories', function (Blueprint $table): void {
            $table->string('meta_title', 180)->nullable()->after('name');
            $table->string('meta_description', 320)->nullable()->after('meta_title');
        });
        Schema::create('hd_slug_redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 24);
            $table->unsignedBigInteger('entity_id');
            $table->string('old_slug', 180);
            $table->timestamps();
            $table->unique(['entity_type', 'old_slug']);
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hd_slug_redirects');
        Schema::table('hd_categories', fn (Blueprint $table) => $table->dropColumn(['meta_title', 'meta_description']));
        Schema::table('hd_products', fn (Blueprint $table) => $table->dropColumn(['meta_title', 'meta_description']));
    }
};
