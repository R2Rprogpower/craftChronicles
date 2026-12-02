<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Services;

use App\Models\User;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Models\FamilyWorkspace;
use App\Modules\FamilyChronicles\Models\FamilyWorkspaceMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FamilyWorkspaceAccess
{
    public const OWNER = 'owner';

    public const ADMIN = 'admin';

    public const CONTRIBUTOR = 'contributor';

    public const VIEWER = 'viewer';

    public const RESEARCHER = 'researcher';

    /** @var list<string> */
    public const ROLES = [self::OWNER, self::ADMIN, self::CONTRIBUTOR, self::VIEWER, self::RESEARCHER];

    /** @return Builder<FamilyPerson> */
    public function accessiblePeople(User $user): Builder
    {
        $workspaceIds = FamilyWorkspaceMember::query()
            ->where('user_id', $user->id)
            ->pluck('family_workspace_id');

        return FamilyPerson::query()->where(function (Builder $query) use ($user, $workspaceIds): void {
            $query->where('user_id', $user->id)
                ->orWhere('linked_user_id', $user->id)
                ->orWhere(function (Builder $shared) use ($workspaceIds): void {
                    $shared->where('visibility', 'workspace')
                        ->whereIn('family_workspace_id', $workspaceIds);
                });
        });
    }

    public function canReadPerson(User $user, FamilyPerson $person): bool
    {
        if ($person->user_id === $user->id || $person->linked_user_id === $user->id) {
            return true;
        }

        return $person->visibility === 'workspace'
            && $person->family_workspace_id !== null
            && $this->membership($user, $person->family_workspace_id) !== null;
    }

    public function canEditPerson(User $user, FamilyPerson $person): bool
    {
        if ($person->user_id === $user->id || $person->linked_user_id === $user->id) {
            return true;
        }

        $role = $this->roleForPerson($user, $person);

        return in_array($role, [self::OWNER, self::ADMIN, self::CONTRIBUTOR], true);
    }

    public function canResearchPerson(User $user, FamilyPerson $person): bool
    {
        if ($this->canEditPerson($user, $person)) {
            return true;
        }

        return $this->roleForPerson($user, $person) === self::RESEARCHER;
    }

    public function canReadSensitivePerson(User $user, FamilyPerson $person): bool
    {
        if ($person->user_id === $user->id || $person->linked_user_id === $user->id) {
            return true;
        }

        return in_array($this->roleForPerson($user, $person), [self::OWNER, self::ADMIN, self::RESEARCHER], true);
    }

    public function canEditSensitivePerson(User $user, FamilyPerson $person): bool
    {
        return $this->canReadSensitivePerson($user, $person);
    }

    public function canManageWorkspace(User $user, FamilyWorkspace $workspace): bool
    {
        return in_array($this->role($user, $workspace), [self::OWNER, self::ADMIN], true);
    }

    public function canDeleteWorkspace(User $user, FamilyWorkspace $workspace): bool
    {
        return $this->role($user, $workspace) === self::OWNER;
    }

    public function role(User $user, FamilyWorkspace $workspace): ?string
    {
        return $this->membership($user, $workspace->id)?->role;
    }

    public function roleForPerson(User $user, FamilyPerson $person): ?string
    {
        if ($person->family_workspace_id === null || $person->visibility !== 'workspace') {
            return null;
        }

        return $this->membership($user, $person->family_workspace_id)?->role;
    }

    public function membership(User $user, int $workspaceId): ?FamilyWorkspaceMember
    {
        return FamilyWorkspaceMember::query()
            ->where('family_workspace_id', $workspaceId)
            ->where('user_id', $user->id)
            ->first();
    }

    public function ensurePersonalWorkspace(User $user): FamilyWorkspace
    {
        $existing = FamilyWorkspace::query()->where('owner_user_id', $user->id)->oldest('id')->first();
        if ($existing !== null) {
            $this->ensureOwnerPerson($user, $existing);

            return $existing;
        }

        return DB::transaction(function () use ($user): FamilyWorkspace {
            $workspace = FamilyWorkspace::query()->create([
                'public_id' => (string) Str::uuid(),
                'owner_user_id' => $user->id,
                'name' => 'Моя семья',
                'description' => 'Личное семейное пространство.',
            ]);
            FamilyWorkspaceMember::query()->create([
                'family_workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'role' => self::OWNER,
                'joined_at' => now(),
            ]);
            $this->ensureOwnerPerson($user, $workspace);

            return $workspace;
        });
    }

    public function ensureOwnerPerson(User $user, FamilyWorkspace $workspace): FamilyPerson
    {
        /** @var FamilyPerson $person */
        $person = FamilyPerson::query()->firstOrCreate([
            'family_workspace_id' => $workspace->id,
            'linked_user_id' => $user->id,
        ], [
            'user_id' => $user->id,
            'visibility' => 'workspace',
            'name' => $user->name,
            'relationship' => 'Я',
            'locale' => 'ru',
        ]);

        if ($person->relationship !== 'Я' || $person->visibility !== 'workspace') {
            $person->update([
                'relationship' => 'Я',
                'visibility' => 'workspace',
            ]);
        }

        return $person;
    }
}
