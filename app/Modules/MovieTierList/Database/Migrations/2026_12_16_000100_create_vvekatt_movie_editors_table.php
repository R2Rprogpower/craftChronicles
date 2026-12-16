<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vvekatt_movie_editors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('singleton_key')->unique();
            $table->string('login_hash');
            $table->string('password_hash');
            $table->char('token_hash', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vvekatt_movie_editors');
    }
};
