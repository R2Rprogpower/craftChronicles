<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $family_workspace_id
 * @property int $user_id
 * @property string $role
 * @property \Illuminate\Support\Carbon|null $joined_at
 * @property-read FamilyWorkspace $workspace
 * @property-read \App\Models\User $user
 */
class FamilyWorkspaceMember extends Model
{
    /** @var list<string> */
    protected $fillable = ['family_workspace_id', 'user_id', 'role', 'joined_at'];

    protected function casts(): array
    {
        return ['joined_at' => 'datetime'];
    }

    /** @return BelongsTo<FamilyWorkspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(FamilyWorkspace::class, 'family_workspace_id');
    }

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
