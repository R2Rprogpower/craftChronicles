<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_workspaces', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('family_workspace_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('family_workspace_id')->constrained('family_workspaces')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 24);
            $table->timestamp('joined_at');
            $table->timestamps();
            $table->unique(['family_workspace_id', 'user_id']);
            $table->index(['user_id', 'role']);
        });

        Schema::create('family_workspace_invitations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('family_workspace_id')->constrained('family_workspaces')->cascadeOnDelete();
            $table->foreignId('invited_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('intended_person_id')->nullable()->constrained('family_people')->nullOnDelete();
            $table->string('email');
            $table->string('role', 24);
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->index(['email', 'expires_at']);
        });

        Schema::table('family_people', function (Blueprint $table): void {
            $table->foreignId('family_workspace_id')
                ->nullable()
                ->after('user_id')
                ->constrained('family_workspaces')
                ->nullOnDelete();
            $table->string('visibility', 16)->default('private')->after('family_workspace_id');
            $table->foreignId('linked_user_id')->nullable()->after('visibility')->constrained('users')->nullOnDelete();
            $table->unique('linked_user_id');
            $table->index(['family_workspace_id', 'visibility']);
        });

        $now = now();
        $userIds = DB::table('family_people')->distinct()->pluck('user_id');
        foreach ($userIds as $userId) {
            $workspaceId = DB::table('family_workspaces')->insertGetId([
                'public_id' => (string) Str::uuid(),
                'owner_user_id' => $userId,
                'name' => 'Личное семейное пространство',
                'description' => 'Создано автоматически для существующих семейных материалов.',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('family_workspace_members')->insert([
                'family_workspace_id' => $workspaceId,
                'user_id' => $userId,
                'role' => 'owner',
                'joined_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('family_people')->where('user_id', $userId)->update([
                'family_workspace_id' => $workspaceId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('family_people', function (Blueprint $table): void {
            $table->dropUnique(['linked_user_id']);
            $table->dropConstrainedForeignId('linked_user_id');
            $table->dropConstrainedForeignId('family_workspace_id');
            $table->dropColumn('visibility');
        });
        Schema::dropIfExists('family_workspace_invitations');
        Schema::dropIfExists('family_workspace_members');
        Schema::dropIfExists('family_workspaces');
    }
};
