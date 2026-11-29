<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('family_people', function (Blueprint $table): void {
            $table->string('first_name', 120)->nullable()->after('name');
            $table->string('middle_name', 120)->nullable()->after('first_name');
            $table->string('last_name', 120)->nullable()->after('middle_name');
            $table->string('maiden_name', 120)->nullable()->after('last_name');
            $table->json('previous_names')->nullable()->after('maiden_name');
            $table->json('alternative_names')->nullable()->after('previous_names');
            $table->date('death_date')->nullable()->after('birth_place');
            $table->unsignedSmallInteger('death_year')->nullable()->after('death_date');
            $table->string('death_place', 160)->nullable()->after('death_year');
            $table->string('burial_place', 200)->nullable()->after('death_place');
            $table->json('languages')->nullable()->after('occupation');
            $table->string('citizenship', 160)->nullable()->after('languages');
        });
    }

    public function down(): void
    {
        Schema::table('family_people', function (Blueprint $table): void {
            $table->dropColumn([
                'first_name', 'middle_name', 'last_name', 'maiden_name',
                'previous_names', 'alternative_names', 'death_date', 'death_year',
                'death_place', 'burial_place', 'languages', 'citizenship',
            ]);
        });
    }
};
