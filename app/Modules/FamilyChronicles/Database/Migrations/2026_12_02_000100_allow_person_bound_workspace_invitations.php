<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('family_workspace_invitations', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
        });

        Schema::table('family_people', function (Blueprint $table): void {
            $table->dropUnique(['linked_user_id']);
            $table->unique(['family_workspace_id', 'linked_user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('family_people', function (Blueprint $table): void {
            $table->dropUnique(['family_workspace_id', 'linked_user_id']);
            $table->unique('linked_user_id');
        });

        DB::table('family_workspace_invitations')
            ->whereNull('email')
            ->update(['email' => 'revoked-invitation@invalid.local']);

        Schema::table('family_workspace_invitations', function (Blueprint $table): void {
            $table->string('email')->nullable(false)->change();
        });
    }
};
