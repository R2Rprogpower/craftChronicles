<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FamilyChronicles\Models\BiographyAnswer;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Models\FamilyRelationship;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebRegistrationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_registration_page(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Create account and continue');
    }

    public function test_guest_can_start_isolated_demo_account_without_credentials(): void
    {
        config()->set('family-chronicles.demo_accounts_enabled', true);

        $response = $this->post('/demo-account');

        $user = User::query()->where('email', 'like', '%@demo.craftchronicles.invalid')->firstOrFail();

        $response->assertRedirect('/family-chronicles');
        $this->assertAuthenticatedAs($user);
        $this->assertStringStartsWith('Тестировщик ', $user->name);
        $this->assertDatabaseHas('family_workspaces', ['owner_user_id' => $user->id]);
        $this->assertDatabaseHas('family_workspace_members', [
            'user_id' => $user->id,
            'role' => 'owner',
        ]);
        $this->assertDatabaseHas('family_people', [
            'user_id' => $user->id,
            'linked_user_id' => $user->id,
            'name' => $user->name,
            'relationship' => 'Я',
            'visibility' => 'workspace',
        ]);
    }

    public function test_starting_demo_account_removes_expired_demo_account_and_files(): void
    {
        config()->set('family-chronicles.demo_accounts_enabled', true);
        Storage::fake('local');

        $expired = User::factory()->create([
            'email' => 'expired@demo.craftchronicles.invalid',
            'created_at' => now()->subDays(8),
        ]);
        Storage::disk('local')->put("family-chronicles/{$expired->id}/profile/file.txt", 'demo');
        Storage::disk('local')->put("family-chronicles/uploads/{$expired->id}/chunk.part", 'demo');

        $this->post('/demo-account')->assertRedirect('/family-chronicles');

        $this->assertDatabaseMissing('users', ['id' => $expired->id]);
        Storage::disk('local')->assertMissing("family-chronicles/{$expired->id}/profile/file.txt");
        Storage::disk('local')->assertMissing("family-chronicles/uploads/{$expired->id}/chunk.part");
    }

    public function test_guest_can_start_filled_demo_with_five_people_and_ten_answers(): void
    {
        config()->set('family-chronicles.demo_accounts_enabled', true);

        $response = $this->post('/demo-account/filled');

        $user = User::query()->where('email', 'like', '%@demo.craftchronicles.invalid')->firstOrFail();
        $owner = FamilyPerson::query()
            ->where('user_id', $user->id)
            ->where('linked_user_id', $user->id)
            ->firstOrFail();

        $response->assertRedirect('/family-chronicles');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Алекс Доу', $owner->name);
        $this->assertSame('Я', $owner->relationship);
        $this->assertSame(5, FamilyPerson::query()->where('user_id', $user->id)->count());
        $this->assertSame(4, FamilyRelationship::query()->where('user_id', $user->id)->count());
        $this->assertSame(10, BiographyAnswer::query()
            ->where('family_person_id', $owner->id)
            ->where('status', 'answered')
            ->count());
        $this->assertDatabaseHas('family_people', [
            'user_id' => $user->id,
            'name' => 'Мира Доу',
            'relationship' => 'мама',
        ]);
        $this->assertDatabaseHas('family_people', [
            'user_id' => $user->id,
            'name' => 'Тео Доу',
            'relationship' => 'дедушка',
        ]);
        $this->assertDatabaseHas('family_workspaces', [
            'owner_user_id' => $user->id,
            'name' => 'Семья Доу — демо',
        ]);
    }

    public function test_login_page_explains_one_click_demo_access_when_enabled(): void
    {
        config()->set('family-chronicles.demo_accounts_enabled', true);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Начать с пустого аккаунта')
            ->assertSee('Открыть заполненное демо')
            ->assertSee('5 человек и 10 ответов')
            ->assertSee('Только вымышленные данные');
    }

    public function test_demo_account_endpoint_is_hidden_when_disabled(): void
    {
        config()->set('family-chronicles.demo_accounts_enabled', false);

        $this->post('/demo-account')->assertNotFound();
        $this->post('/demo-account/filled')->assertNotFound();
        $this->assertGuest();
    }

    public function test_demo_account_returns_to_the_invitation_that_required_login(): void
    {
        config()->set('family-chronicles.demo_accounts_enabled', true);

        $this->withSession(['url.intended' => 'http://localhost/family-chronicles/invitations/example-token'])
            ->post('/demo-account')
            ->assertRedirect('http://localhost/family-chronicles/invitations/example-token');
    }

    public function test_guest_can_register_and_is_redirected_to_family_chronicles(): void
    {
        $response = $this->post('/register', [
            'name' => 'Ruslan',
            'email' => 'ruslan@example.test',
            'password' => 'long-test-password',
            'password_confirmation' => 'long-test-password',
        ]);

        $user = User::query()->where('email', 'ruslan@example.test')->firstOrFail();

        $response->assertRedirect('/family-chronicles');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('family_people', [
            'user_id' => $user->id,
            'linked_user_id' => $user->id,
            'relationship' => 'Я',
        ]);
    }

    public function test_registration_rejects_duplicate_email_and_short_password(): void
    {
        User::factory()->create(['email' => 'used@example.test']);

        $this->from('/register')->post('/register', [
            'name' => 'Ruslan',
            'email' => 'used@example.test',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }
}
