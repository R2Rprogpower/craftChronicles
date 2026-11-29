<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $public_id
 * @property int $owner_user_id
 * @property string $name
 * @property string|null $description
 * @property-read \App\Models\User $owner
 * @property-read \Illuminate\Database\Eloquent\Collection<int, FamilyWorkspaceMember> $members
 * @property-read \Illuminate\Database\Eloquent\Collection<int, FamilyWorkspaceInvitation> $invitations
 * @property-read \Illuminate\Database\Eloquent\Collection<int, FamilyPerson> $people
 */
class FamilyWorkspace extends Model
{
    /** @var list<string> */
    protected $fillable = ['public_id', 'owner_user_id', 'name', 'description'];

    /** @return BelongsTo<\App\Models\User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'owner_user_id');
    }

    /** @return HasMany<FamilyWorkspaceMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(FamilyWorkspaceMember::class);
    }

    /** @return HasMany<FamilyWorkspaceInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(FamilyWorkspaceInvitation::class);
    }

    /** @return HasMany<FamilyPerson, $this> */
    public function people(): HasMany
    {
        return $this->hasMany(FamilyPerson::class);
    }
}
