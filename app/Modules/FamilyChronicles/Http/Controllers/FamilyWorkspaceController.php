<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Models\FamilyWorkspace;
use App\Modules\FamilyChronicles\Models\FamilyWorkspaceInvitation;
use App\Modules\FamilyChronicles\Models\FamilyWorkspaceMember;
use App\Modules\FamilyChronicles\Services\FamilyWorkspaceAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FamilyWorkspaceController extends Controller
{
    public function __construct(private readonly FamilyWorkspaceAccess $access) {}

    public function index(Request $request): JsonResponse
    {
        $this->access->ensurePersonalWorkspace($request->user());

        /** @var \Illuminate\Database\Eloquent\Collection<int, FamilyWorkspaceMember> $memberships */
        $memberships = FamilyWorkspaceMember::query()
            ->with(['workspace.members.user'])
            ->where('user_id', $request->user()->id)
            ->orderBy('joined_at')
            ->get();

        return response()->json([
            'workspaces' => $memberships->map(fn (FamilyWorkspaceMember $membership): array => [
                ...$this->workspacePayload($membership->workspace, $request->user()),
                'role' => $membership->role,
            ]),
            'roles' => $this->roleDescriptions(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $workspace = DB::transaction(function () use ($request, $validated): FamilyWorkspace {
            $workspace = FamilyWorkspace::query()->create([
                ...$validated,
                'public_id' => (string) Str::uuid(),
                'owner_user_id' => $request->user()->id,
            ]);
            FamilyWorkspaceMember::query()->create([
                'family_workspace_id' => $workspace->id,
                'user_id' => $request->user()->id,
                'role' => FamilyWorkspaceAccess::OWNER,
                'joined_at' => now(),
            ]);
            $this->access->ensureOwnerPerson($request->user(), $workspace);

            return $workspace;
        });

        $workspace->load('members.user');

        return response()->json(['workspace' => $this->workspacePayload($workspace, $request->user())], 201);
    }

    public function update(Request $request, FamilyWorkspace $workspace): JsonResponse
    {
        abort_unless($this->access->canManageWorkspace($request->user(), $workspace), 404);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $workspace->update($validated);
        $workspace->load('members.user');

        return response()->json(['workspace' => $this->workspacePayload($workspace, $request->user())]);
    }

    public function invite(Request $request, FamilyWorkspace $workspace): JsonResponse
    {
        abort_unless($this->access->canManageWorkspace($request->user(), $workspace), 404);
        $validated = $request->validate([
            'email' => ['nullable', 'email:rfc', 'max:255', 'required_without:intended_person_id'],
            'role' => ['required', Rule::in([
                FamilyWorkspaceAccess::ADMIN,
                FamilyWorkspaceAccess::CONTRIBUTOR,
                FamilyWorkspaceAccess::VIEWER,
                FamilyWorkspaceAccess::RESEARCHER,
            ])],
            'intended_person_id' => ['nullable', 'integer', 'required_without:email'],
        ]);
        $email = isset($validated['email']) && trim((string) $validated['email']) !== ''
            ? Str::lower(trim((string) $validated['email']))
            : null;
        /** @var User|null $existingUser */
        $existingUser = $email === null
            ? null
            : User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($existingUser !== null && $this->access->membership($existingUser, $workspace->id) !== null) {
            throw ValidationException::withMessages(['email' => 'Пользователь уже состоит в этом пространстве.']);
        }
        $intendedPerson = null;
        if (! empty($validated['intended_person_id'])) {
            $intendedPerson = FamilyPerson::query()->findOrFail((int) $validated['intended_person_id']);
            abort_unless(
                $intendedPerson->family_workspace_id === $workspace->id && $intendedPerson->linked_user_id === null,
                404,
            );
        }

        $plainToken = Str::random(64);
        $invitation = FamilyWorkspaceInvitation::query()->create([
            'family_workspace_id' => $workspace->id,
            'invited_by_user_id' => $request->user()->id,
            'intended_person_id' => $intendedPerson?->id,
            'email' => $email,
            'role' => $validated['role'],
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addDays(7),
        ]);

        return response()->json([
            'invitation' => [
                'id' => $invitation->id,
                'email' => $invitation->email,
                'role' => $invitation->role,
                'intended_person_id' => $invitation->intended_person_id,
                'intended_person_name' => $intendedPerson?->name,
                'intended_person_relationship' => $intendedPerson?->relationship,
                'expires_at' => $invitation->expires_at,
                'accept_url' => route('family-chronicles.invitations.show', ['token' => $plainToken]),
            ],
        ], 201);
    }

    public function showInvitation(Request $request, string $token): View
    {
        $invitation = FamilyWorkspaceInvitation::query()
            ->with(['workspace', 'intendedPerson'])
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();

        return view('family-chronicles.invitation', [
            'invitation' => $invitation,
            'token' => $token,
            'emailMatches' => $invitation->email === null
                || Str::lower($request->user()->email) === $invitation->email,
            'available' => $invitation->accepted_at === null && ! $invitation->expires_at->isPast(),
        ]);
    }

    public function accept(Request $request, string $token): JsonResponse|RedirectResponse
    {
        $invitation = DB::transaction(function () use ($request, $token): FamilyWorkspaceInvitation {
            /** @var FamilyWorkspaceInvitation $invitation */
            $invitation = FamilyWorkspaceInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->firstOrFail();
            abort_if($invitation->accepted_at !== null || $invitation->expires_at->isPast(), 410);
            if ($invitation->email !== null) {
                abort_unless(Str::lower($request->user()->email) === $invitation->email, 403);
            }
            abort_if(
                $this->access->membership($request->user(), $invitation->family_workspace_id) !== null,
                409,
                'Вы уже состоите в этом семейном пространстве.',
            );

            if ($invitation->intended_person_id !== null) {
                $linked = FamilyPerson::query()
                    ->whereKey($invitation->intended_person_id)
                    ->whereNull('linked_user_id')
                    ->update(['linked_user_id' => $request->user()->id]);
                abort_if($linked !== 1, 410, 'Карточка человека уже связана с другим аккаунтом.');
            }

            FamilyWorkspaceMember::query()->updateOrCreate([
                'family_workspace_id' => $invitation->family_workspace_id,
                'user_id' => $request->user()->id,
            ], [
                'role' => $invitation->role,
                'joined_at' => now(),
            ]);
            $invitation->update(['accepted_at' => now()]);

            return $invitation;
        });

        if (! $request->expectsJson()) {
            return redirect()->route('family-chronicles.index')->with('status', 'Приглашение принято.');
        }

        return response()->json([
            'message' => 'Приглашение принято.',
            'workspace_id' => $invitation->family_workspace_id,
        ]);
    }

    public function updateMember(
        Request $request,
        FamilyWorkspace $workspace,
        FamilyWorkspaceMember $member,
    ): JsonResponse {
        abort_unless($this->access->canManageWorkspace($request->user(), $workspace), 404);
        abort_unless($member->family_workspace_id === $workspace->id, 404);
        abort_if($member->role === FamilyWorkspaceAccess::OWNER, 422, 'Роль владельца нельзя изменить.');
        $validated = $request->validate([
            'role' => ['required', Rule::in([
                FamilyWorkspaceAccess::ADMIN,
                FamilyWorkspaceAccess::CONTRIBUTOR,
                FamilyWorkspaceAccess::VIEWER,
                FamilyWorkspaceAccess::RESEARCHER,
            ])],
        ]);
        $member->update(['role' => $validated['role']]);

        return response()->json(['member' => $this->memberPayload($member->load('user'))]);
    }

    public function destroyMember(
        Request $request,
        FamilyWorkspace $workspace,
        FamilyWorkspaceMember $member,
    ): JsonResponse {
        abort_unless($this->access->canManageWorkspace($request->user(), $workspace), 404);
        abort_unless($member->family_workspace_id === $workspace->id, 404);
        abort_if($member->role === FamilyWorkspaceAccess::OWNER, 422, 'Владельца нельзя удалить.');
        $member->delete();

        return response()->json(['message' => 'Участник удалён из семейного пространства.']);
    }

    public function sharePerson(Request $request, FamilyPerson $person): JsonResponse
    {
        abort_unless($person->user_id === $request->user()->id, 404);
        $validated = $request->validate([
            'family_workspace_id' => ['nullable', 'integer'],
            'visibility' => ['required', Rule::in(['private', 'workspace'])],
        ]);

        $workspaceId = $validated['family_workspace_id'];
        if ($validated['visibility'] === 'workspace') {
            if ($workspaceId === null) {
                throw ValidationException::withMessages(['family_workspace_id' => 'Выберите семейное пространство.']);
            }
            $workspace = FamilyWorkspace::query()->findOrFail($workspaceId);
            abort_unless($this->access->role($request->user(), $workspace) !== null, 404);
        }

        $person->update([
            'family_workspace_id' => $workspaceId,
            'visibility' => $validated['visibility'],
        ]);

        return response()->json(['person' => $person->fresh()]);
    }

    /** @return array<string, mixed> */
    private function workspacePayload(FamilyWorkspace $workspace, User $viewer): array
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, FamilyWorkspaceMember> $members */
        $members = $workspace->members;
        /** @var \Illuminate\Database\Eloquent\Collection<int, FamilyPerson> $unlinkedPeople */
        $unlinkedPeople = $workspace->people()
            ->whereNull('linked_user_id')
            ->orderBy('name')
            ->get(['id', 'name', 'relationship']);

        return [
            'id' => $workspace->id,
            'public_id' => $workspace->public_id,
            'name' => $workspace->name,
            'description' => $workspace->description,
            'owner_user_id' => $workspace->owner_user_id,
            'can_manage' => $this->access->canManageWorkspace($viewer, $workspace),
            'members' => $members->map(fn (FamilyWorkspaceMember $member): array => $this->memberPayload($member))->values(),
            'unlinked_people' => $unlinkedPeople
                ->map(static fn (FamilyPerson $person): array => [
                    'id' => $person->id,
                    'name' => $person->name,
                    'relationship' => $person->relationship,
                ])
                ->values(),
        ];
    }

    /** @return array<string, mixed> */
    private function memberPayload(FamilyWorkspaceMember $member): array
    {
        return [
            'id' => $member->id,
            'user_id' => $member->user_id,
            'name' => $member->user->name,
            'email' => $member->user->email,
            'role' => $member->role,
            'joined_at' => $member->joined_at,
        ];
    }

    /** @return array<string, string> */
    private function roleDescriptions(): array
    {
        return [
            FamilyWorkspaceAccess::OWNER => 'Владелец: полный контроль пространства.',
            FamilyWorkspaceAccess::ADMIN => 'Администратор: контент и участники.',
            FamilyWorkspaceAccess::CONTRIBUTOR => 'Участник: редактирование семейных материалов.',
            FamilyWorkspaceAccess::RESEARCHER => 'Исследователь: события, источники и свидетельства.',
            FamilyWorkspaceAccess::VIEWER => 'Читатель: только просмотр.',
        ];
    }
}
