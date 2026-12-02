<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FamilyChronicles\Models\FamilyClaim;
use App\Modules\FamilyChronicles\Models\FamilyLifeEvent;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Models\FamilyRelationship;
use App\Modules\FamilyChronicles\Models\FamilyWorkspace;
use App\Modules\FamilyChronicles\Models\FamilyWorkspaceMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FamilyWorkspaceFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_invite_member_and_explicitly_share_profile(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create(['email' => 'viewer@example.test']);

        $workspaceId = (int) $this->actingAs($owner)->postJson('/family-chronicles/workspaces', [
            'name' => 'Семья Рагимовых',
        ])->assertCreated()->json('workspace.id');
        $linkedPerson = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'family_workspace_id' => $workspaceId,
            'visibility' => 'private',
            'name' => 'Карточка участника',
        ]);

        $invitation = $this->actingAs($owner)->postJson("/family-chronicles/workspaces/{$workspaceId}/invitations", [
            'email' => $viewer->email,
            'role' => 'viewer',
            'intended_person_id' => $linkedPerson->id,
        ])->assertCreated();
        $token = basename((string) $invitation->json('invitation.accept_url'));

        $this->actingAs($viewer)->postJson("/family-chronicles/invitations/{$token}")
            ->assertOk();
        $this->assertSame($viewer->id, $linkedPerson->fresh()->linked_user_id);

        $person = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'family_workspace_id' => $workspaceId,
            'visibility' => 'private',
            'name' => 'Тамара',
        ]);
        $this->actingAs($viewer)->getJson("/family-chronicles/state?person_id={$person->id}")->assertNotFound();

        $this->actingAs($owner)->patchJson("/family-chronicles/people/{$person->id}/sharing", [
            'family_workspace_id' => $workspaceId,
            'visibility' => 'workspace',
        ])->assertOk();

        $this->actingAs($viewer)->getJson("/family-chronicles/state?person_id={$person->id}")
            ->assertOk()
            ->assertJsonPath('permissions.read', true)
            ->assertJsonPath('permissions.edit', false)
            ->assertJsonPath('permissions.role', 'viewer');
    }

    public function test_roles_limit_writes_and_research_access(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $researcher = User::factory()->create();
        $workspace = FamilyWorkspace::query()->create([
            'public_id' => fake()->uuid(),
            'owner_user_id' => $owner->id,
            'name' => 'Общее пространство',
        ]);
        foreach ([[$owner, 'owner'], [$viewer, 'viewer'], [$researcher, 'researcher']] as [$user, $role]) {
            FamilyWorkspaceMember::query()->create([
                'family_workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'role' => $role,
                'joined_at' => now(),
            ]);
        }
        $person = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'family_workspace_id' => $workspace->id,
            'visibility' => 'workspace',
            'name' => 'Руслан',
        ]);

        $this->actingAs($viewer)->patchJson("/family-chronicles/people/{$person->id}", [
            'name' => 'Изменённое имя',
            'relatives_complete' => false,
        ])->assertNotFound();

        $this->actingAs($researcher)->postJson('/family-chronicles/events', [
            'title' => 'Переезд',
            'event_type' => 'relocation',
            'date_precision' => 'year',
            'occurred_year' => 2001,
            'confidence' => 'certain',
            'people' => [['id' => $person->id, 'role' => 'участник']],
        ])->assertCreated();
    }

    public function test_invitation_is_email_bound_one_time_and_expiring(): void
    {
        $owner = User::factory()->create();
        $recipient = User::factory()->create(['email' => 'recipient@example.test']);
        $outsider = User::factory()->create(['email' => 'other@example.test']);
        $workspaceId = (int) $this->actingAs($owner)->postJson('/family-chronicles/workspaces', [
            'name' => 'Архив семьи',
        ])->json('workspace.id');
        $response = $this->actingAs($owner)->postJson("/family-chronicles/workspaces/{$workspaceId}/invitations", [
            'email' => $recipient->email,
            'role' => 'contributor',
        ]);
        $token = basename((string) $response->json('invitation.accept_url'));

        $this->actingAs($outsider)->postJson("/family-chronicles/invitations/{$token}")->assertForbidden();
        $this->actingAs($recipient)->postJson("/family-chronicles/invitations/{$token}")->assertOk();
        $this->actingAs($recipient)->postJson("/family-chronicles/invitations/{$token}")->assertGone();
    }

    public function test_owner_can_invite_by_person_link_without_email(): void
    {
        $owner = User::factory()->create(['name' => 'Руслан']);
        $recipient = User::factory()->create();
        $workspaceId = (int) $this->actingAs($owner)
            ->getJson('/family-chronicles/workspaces')
            ->assertOk()
            ->json('workspaces.0.id');
        $person = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'family_workspace_id' => $workspaceId,
            'visibility' => 'workspace',
            'name' => 'Карина Тестовая',
            'relationship' => 'сестра',
        ]);

        $response = $this->actingAs($owner)
            ->postJson("/family-chronicles/workspaces/{$workspaceId}/invitations", [
                'role' => 'contributor',
                'intended_person_id' => $person->id,
            ])
            ->assertCreated()
            ->assertJsonPath('invitation.email', null)
            ->assertJsonPath('invitation.intended_person_name', 'Карина Тестовая')
            ->assertJsonPath('invitation.intended_person_relationship', 'сестра');
        $token = basename((string) $response->json('invitation.accept_url'));

        $this->actingAs($recipient)->postJson("/family-chronicles/invitations/{$token}")
            ->assertOk();

        $this->assertDatabaseHas('family_workspace_members', [
            'family_workspace_id' => $workspaceId,
            'user_id' => $recipient->id,
            'role' => 'contributor',
        ]);
        $this->assertSame($recipient->id, $person->fresh()->linked_user_id);
        $this->actingAs(User::factory()->create())
            ->postJson("/family-chronicles/invitations/{$token}")
            ->assertGone();
    }

    public function test_person_link_invitation_requires_an_unlinked_person_from_the_workspace(): void
    {
        $owner = User::factory()->create();
        $workspaceId = (int) $this->actingAs($owner)
            ->getJson('/family-chronicles/workspaces')
            ->json('workspaces.0.id');

        $this->actingAs($owner)
            ->postJson("/family-chronicles/workspaces/{$workspaceId}/invitations", ['role' => 'viewer'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('intended_person_id');

        $ownerPerson = FamilyPerson::query()
            ->where('family_workspace_id', $workspaceId)
            ->where('linked_user_id', $owner->id)
            ->firstOrFail();
        $this->actingAs($owner)
            ->postJson("/family-chronicles/workspaces/{$workspaceId}/invitations", [
                'role' => 'viewer',
                'intended_person_id' => $ownerPerson->id,
            ])
            ->assertNotFound();
    }

    public function test_sensitive_medical_history_has_stricter_access_than_shared_profile(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $researcher = User::factory()->create();
        $workspace = FamilyWorkspace::query()->create([
            'public_id' => fake()->uuid(),
            'owner_user_id' => $owner->id,
            'name' => 'Семейное исследование',
        ]);
        foreach ([[$owner, 'owner'], [$viewer, 'viewer'], [$researcher, 'researcher']] as [$user, $role]) {
            FamilyWorkspaceMember::query()->create([
                'family_workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'role' => $role,
                'joined_at' => now(),
            ]);
        }
        $person = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'family_workspace_id' => $workspace->id,
            'visibility' => 'workspace',
            'name' => 'Анна',
        ]);

        $this->actingAs($viewer)
            ->getJson("/family-chronicles/state?person_id={$person->id}")
            ->assertOk();
        $this->actingAs($viewer)
            ->getJson("/family-chronicles/people/{$person->id}/medical-records")
            ->assertNotFound();

        $this->actingAs($researcher)->postJson("/family-chronicles/people/{$person->id}/medical-records", [
            'category' => 'allergy',
            'title' => 'Аллергия на пенициллин',
            'status' => 'current',
            'visibility' => 'workspace',
            'confidence' => 'certain',
        ])->assertCreated();

        $this->actingAs($researcher)
            ->getJson("/family-chronicles/people/{$person->id}/medical-records")
            ->assertOk()
            ->assertJsonPath('records.0.title', 'Аллергия на пенициллин');
    }

    public function test_expanded_person_registry_round_trips_through_json_export(): void
    {
        $user = User::factory()->create();
        $personId = (int) $this->actingAs($user)->postJson('/family-chronicles/people', [
            'name' => 'Тамара Ивановна Рагимова',
            'first_name' => 'Тамара',
            'middle_name' => 'Ивановна',
            'last_name' => 'Рагимова',
            'maiden_name' => 'Петрова',
            'previous_names' => ['Сидорова'],
            'alternative_names' => ['Тома', 'Тамарочка'],
            'birth_date' => '1948-04-03',
            'death_date' => '2020-09-12',
            'death_place' => 'Харьков',
            'burial_place' => 'Кладбище № 13',
            'languages' => ['русский', 'украинский'],
            'citizenship' => 'Украина',
        ])->assertCreated()->json('person.id');

        $this->actingAs($user)
            ->get("/family-chronicles/people/{$personId}/exports/json")
            ->assertOk()
            ->assertJsonPath('person.maiden_name', 'Петрова')
            ->assertJsonPath('person.alternative_names.0', 'Тома')
            ->assertJsonPath('person.death_date', '2020-09-12')
            ->assertJsonPath('person.languages.1', 'украинский');
    }

    public function test_discovery_reports_gaps_and_never_exposes_private_people(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        FamilyPerson::query()->create(['user_id' => $user->id, 'name' => 'Доступный профиль']);
        FamilyPerson::query()->create([
            'user_id' => $other->id,
            'name' => 'Скрытый профиль',
            'birth_place' => 'Секретное место',
        ]);

        $this->actingAs($user)
            ->getJson('/family-chronicles/discovery')
            ->assertOk()
            ->assertJsonPath('summary.people', 1)
            ->assertJsonPath('profile_gaps.0.name', 'Доступный профиль')
            ->assertJsonMissing(['name' => 'Скрытый профиль'])
            ->assertJsonMissing(['place' => 'Секретное место']);
    }

    public function test_shared_biography_cannot_reveal_private_relationships_events_or_export_data(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $workspace = FamilyWorkspace::query()->create([
            'public_id' => fake()->uuid(),
            'owner_user_id' => $owner->id,
            'name' => 'Семейная биография',
        ]);
        foreach ([[$owner, 'owner'], [$viewer, 'viewer']] as [$user, $role]) {
            FamilyWorkspaceMember::query()->create([
                'family_workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'role' => $role,
                'joined_at' => now(),
            ]);
        }
        $shared = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'family_workspace_id' => $workspace->id,
            'visibility' => 'workspace',
            'name' => 'Открытая карточка',
        ]);
        $private = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'visibility' => 'private',
            'name' => 'Скрытый родственник',
        ]);
        FamilyRelationship::query()->create([
            'user_id' => $owner->id,
            'family_person_id' => $shared->id,
            'related_person_id' => $private->id,
            'pair_key' => FamilyRelationship::pairKey($shared->id, $private->id),
            'relationship' => 'brother',
            'inverse_relationship' => 'sister',
        ]);
        $event = FamilyLifeEvent::query()->create([
            'user_id' => $owner->id,
            'title' => 'Секретное совместное событие',
            'event_type' => 'other',
            'date_precision' => 'unknown',
            'confidence' => 'certain',
        ]);
        $event->people()->attach([$shared->id => ['role' => 'участник'], $private->id => ['role' => 'участник']]);
        FamilyClaim::query()->create([
            'user_id' => $owner->id,
            'subject_person_id' => $shared->id,
            'author_person_id' => $private->id,
            'topic' => 'Доступное свидетельство',
            'statement' => 'Текст о доступной карточке.',
            'source_type' => 'oral',
            'confidence' => 'uncertain',
            'status' => 'unverified',
        ]);

        $this->actingAs($viewer)
            ->get("/family-chronicles/people/{$shared->id}/biography")
            ->assertOk()
            ->assertSee('Открытая карточка')
            ->assertSee('Доступное свидетельство')
            ->assertDontSee('Скрытый родственник')
            ->assertDontSee('Секретное совместное событие');

        foreach (['json', 'gedcom', 'archive'] as $format) {
            $this->actingAs($viewer)
                ->get("/family-chronicles/people/{$shared->id}/exports/{$format}")
                ->assertNotFound();
        }
    }
}
