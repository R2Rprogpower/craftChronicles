<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $family_workspace_id
 * @property int $invited_by_user_id
 * @property int|null $intended_person_id
 * @property string|null $email
 * @property string $role
 * @property string $token_hash
 * @property \Illuminate\Support\Carbon $expires_at
 * @property \Illuminate\Support\Carbon|null $accepted_at
 * @property-read FamilyWorkspace $workspace
 * @property-read FamilyPerson|null $intendedPerson
 */
class FamilyWorkspaceInvitation extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'family_workspace_id', 'invited_by_user_id', 'intended_person_id', 'email', 'role',
        'token_hash', 'expires_at', 'accepted_at',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'accepted_at' => 'datetime'];
    }

    /** @return BelongsTo<FamilyWorkspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(FamilyWorkspace::class, 'family_workspace_id');
    }

    /** @return BelongsTo<FamilyPerson, $this> */
    public function intendedPerson(): BelongsTo
    {
        return $this->belongsTo(FamilyPerson::class, 'intended_person_id');
    }
}
