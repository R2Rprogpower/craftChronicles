<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FamilyChronicles\Models\BiographyAnswer;
use App\Modules\FamilyChronicles\Models\BiographyAttachment;
use App\Modules\FamilyChronicles\Models\FamilyLifeEvent;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Models\FamilyRelationship;
use App\Modules\FamilyChronicles\Services\QuestionBank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class FamilyChroniclesFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/family-chronicles')->assertRedirect('/login');
        $this->getJson('/family-chronicles/state')->assertUnauthorized();
    }

    public function test_authenticated_user_can_open_accessible_single_page_interface(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/family-chronicles')
            ->assertOk()
            ->assertSee('Семейная летопись')
            ->assertSee('Вопрос дня')
            ->assertSee('family-chronicles.js');
    }

    public function test_user_can_create_a_person_and_receive_stable_daily_question(): void
    {
        $user = User::factory()->create();

        $personResponse = $this->actingAs($user)->postJson('/family-chronicles/people', [
            'name' => 'Анна',
            'birth_year' => 1952,
            'relationship' => 'мама',
        ]);

        $personResponse->assertCreated()->assertJsonPath('person.name', 'Анна');
        $personId = (int) $personResponse->json('person.id');

        $first = $this->actingAs($user)->getJson("/family-chronicles/state?person_id={$personId}")
            ->assertOk()
            ->assertJsonPath('active_person_id', $personId)
            ->assertJsonCount(count((new QuestionBank)->availableFor(1952)), 'questions');

        $dailyKey = (string) $first->json('daily_question_key');
        $this->assertNotSame('', $dailyKey);

        $this->actingAs($user)->postJson('/family-chronicles/answers', [
            'person_id' => $personId,
            'question_key' => $dailyKey,
            'status' => 'answered',
            'text' => 'Подробное семейное воспоминание.',
        ])->assertOk()->assertJsonPath('answer.status', 'answered');

        $this->actingAs($user)->getJson("/family-chronicles/state?person_id={$personId}")
            ->assertOk()
            ->assertJsonPath('daily_question_key', $dailyKey)
            ->assertJsonPath("answers.{$dailyKey}.text", 'Подробное семейное воспоминание.')
            ->assertJsonPath('progress.answered', 1);
    }

    public function test_users_cannot_read_or_change_another_users_family_data(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $person = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'name' => 'Закрытый профиль',
            'birth_year' => 1960,
            'locale' => 'ru',
        ]);
        $questionKey = (new QuestionBank)->all()[0]['key'];
        $answer = BiographyAnswer::query()->create([
            'user_id' => $owner->id,
            'family_person_id' => $person->id,
            'question_key' => $questionKey,
            'status' => 'answered',
            'text' => 'Приватный ответ',
        ]);

        $this->actingAs($outsider)
            ->getJson("/family-chronicles/state?person_id={$person->id}")
            ->assertNotFound();

        $this->actingAs($outsider)->postJson('/family-chronicles/answers', [
            'person_id' => $person->id,
            'question_key' => $questionKey,
            'status' => 'answered',
            'text' => 'Попытка подмены',
        ])->assertNotFound();

        $this->actingAs($outsider)
            ->postJson("/family-chronicles/answers/{$answer->id}/attachments", [
                'file' => UploadedFile::fake()->create('photo.jpg', 10, 'image/jpeg'),
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('biography_answers', [
            'id' => $answer->id,
            'text' => 'Приватный ответ',
        ]);
    }

    public function test_owner_can_upload_and_delete_private_attachment(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $person = FamilyPerson::query()->create([
            'user_id' => $user->id,
            'name' => 'Пётр',
            'locale' => 'ru',
        ]);
        $answer = BiographyAnswer::query()->create([
            'user_id' => $user->id,
            'family_person_id' => $person->id,
            'question_key' => (new QuestionBank)->all()[0]['key'],
            'status' => 'draft',
            'text' => 'Черновик',
        ]);

        $response = $this->actingAs($user)
            ->postJson("/family-chronicles/answers/{$answer->id}/attachments", [
                'file' => UploadedFile::fake()->create('family-photo.jpg', 10, 'image/jpeg'),
            ])
            ->assertCreated()
            ->assertJsonPath('attachment.name', 'family-photo.jpg')
            ->assertJsonPath('attachment.sha256', fn (mixed $checksum): bool => is_string($checksum) && strlen($checksum) === 64);

        $attachmentId = (int) $response->json('attachment.id');
        $path = (string) $this->app['db']->table('biography_attachments')->where('id', $attachmentId)->value('path');
        Storage::disk('local')->assertExists($path);

        Storage::disk('local')->put($path, 'corrupted after upload');
        $this->actingAs($user)
            ->get("/family-chronicles/attachments/{$attachmentId}")
            ->assertStatus(409);

        $this->actingAs($user)
            ->patchJson("/family-chronicles/attachments/{$attachmentId}", [
                'caption' => 'Подпись и источник фотографии',
            ])
            ->assertOk()
            ->assertJsonPath('attachment.caption', 'Подпись и источник фотографии');

        $this->actingAs($user)
            ->deleteJson("/family-chronicles/attachments/{$attachmentId}")
            ->assertOk();

        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseMissing('biography_attachments', ['id' => $attachmentId]);
    }

    public function test_retried_attachment_upload_is_idempotent(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $person = FamilyPerson::query()->create([
            'user_id' => $user->id,
            'name' => 'Анна',
            'locale' => 'ru',
        ]);
        $answer = $this->createBiographyAnswer($user, $person);
        $token = '95d65de7-2fbb-4c88-9eef-1a4b9a4b4330';

        $first = $this->actingAs($user)
            ->postJson("/family-chronicles/answers/{$answer->id}/attachments", [
                'upload_token' => $token,
                'file' => UploadedFile::fake()->create('interview.webm', 12, 'audio/webm'),
            ])
            ->assertCreated();
        $attachmentId = (int) $first->json('attachment.id');

        $this->actingAs($user)
            ->postJson("/family-chronicles/answers/{$answer->id}/attachments", [
                'upload_token' => $token,
                'file' => UploadedFile::fake()->create('interview.webm', 12, 'audio/webm'),
            ])
            ->assertOk()
            ->assertJsonPath('replayed', true)
            ->assertJsonPath('attachment.id', $attachmentId);

        $this->assertDatabaseCount('biography_attachments', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles('family-chronicles'));
    }

    public function test_large_attachment_can_resume_chunk_upload_and_complete_idempotently(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $person = FamilyPerson::query()->create([
            'user_id' => $user->id,
            'name' => 'Хранитель архива',
            'locale' => 'ru',
        ]);
        $answer = $this->createBiographyAnswer($user, $person);
        $token = '4fc9c67a-0173-4d9c-b0ce-848bfa70beef';
        $contents = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
        $chunks = [substr($contents, 0, 24), substr($contents, 24)];

        $started = $this->actingAs($user)->postJson("/family-chronicles/answers/{$answer->id}/uploads", [
            'upload_token' => $token,
            'original_name' => 'family-archive.pdf',
            'mime_type' => 'application/pdf',
            'size' => strlen($contents),
            'total_chunks' => count($chunks),
            'sha256' => hash('sha256', $contents),
        ])->assertCreated()->assertJsonPath('upload.received_chunks', []);
        $uploadId = (int) $started->json('upload.id');

        $outsider = User::factory()->create();
        $this->actingAs($outsider)->postJson("/family-chronicles/uploads/{$uploadId}/chunks/0", [
            'chunk' => UploadedFile::fake()->createWithContent('private.part', $chunks[0]),
        ])->assertNotFound();
        $this->actingAs($outsider)
            ->postJson("/family-chronicles/uploads/{$uploadId}/complete")
            ->assertNotFound();

        $this->actingAs($user)->postJson("/family-chronicles/uploads/{$uploadId}/chunks/1", [
            'chunk' => UploadedFile::fake()->createWithContent('chunk-1.part', $chunks[1]),
        ])->assertOk()->assertJsonPath('upload.received_chunks', [1]);

        $this->actingAs($user)->postJson("/family-chronicles/answers/{$answer->id}/uploads", [
            'upload_token' => $token,
            'original_name' => 'family-archive.pdf',
            'mime_type' => 'application/pdf',
            'size' => strlen($contents),
            'total_chunks' => count($chunks),
            'sha256' => hash('sha256', $contents),
        ])->assertOk()->assertJsonPath('upload.received_chunks', [1]);

        $this->actingAs($user)->postJson("/family-chronicles/uploads/{$uploadId}/chunks/0", [
            'chunk' => UploadedFile::fake()->createWithContent('chunk-0.part', $chunks[0]),
        ])->assertOk()->assertJsonPath('upload.received_chunks', [0, 1]);

        $completed = $this->actingAs($user)
            ->postJson("/family-chronicles/uploads/{$uploadId}/complete")
            ->assertCreated()
            ->assertJsonPath('attachment.name', 'family-archive.pdf')
            ->assertJsonPath('attachment.sha256', hash('sha256', $contents));
        $attachmentId = (int) $completed->json('attachment.id');

        $this->actingAs($user)
            ->postJson("/family-chronicles/uploads/{$uploadId}/complete")
            ->assertOk()
            ->assertJsonPath('replayed', true)
            ->assertJsonPath('attachment.id', $attachmentId);

        $path = (string) BiographyAttachment::query()->findOrFail($attachmentId)->path;
        $this->assertSame($contents, Storage::disk('local')->get($path));
        Storage::disk('local')->assertMissing("family-chronicles/uploads/{$user->id}/{$token}/0.part");
        $this->assertDatabaseCount('biography_attachments', 1);
    }

    public function test_audio_transcript_can_be_reviewed_and_exported_without_changing_original(): void
    {
        $user = User::factory()->create();
        $person = FamilyPerson::query()->create([
            'user_id' => $user->id,
            'name' => 'Интервьюируемый',
            'locale' => 'ru',
        ]);
        $answer = $this->createBiographyAnswer($user, $person);
        $attachment = $this->createBiographyAttachment($user, $answer, 'interview.webm');
        $attachment->update(['mime_type' => 'audio/webm']);

        $this->actingAs($user)
            ->patchJson("/family-chronicles/attachments/{$attachment->id}", [
                'caption' => 'Интервью дома',
                'transcript' => 'Проверенная человеком расшифровка.',
                'transcript_language' => 'ru',
                'transcript_status' => 'reviewed',
            ])
            ->assertOk()
            ->assertJsonPath('attachment.transcript_status', 'reviewed');

        $this->actingAs($user)
            ->get("/family-chronicles/people/{$person->id}/exports/json")
            ->assertOk()
            ->assertJsonPath('answers.0.attachments.0.transcript', 'Проверенная человеком расшифровка.')
            ->assertJsonPath('answers.0.attachments.0.transcript_language', 'ru')
            ->assertJsonPath('answers.0.attachments.0.transcript_status', 'reviewed');
    }

    public function test_event_coordinates_are_private_validated_and_returned_for_local_map(): void
    {
        $user = User::factory()->create();
        $person = FamilyPerson::query()->create([
            'user_id' => $user->id,
            'name' => 'Путешественник',
            'locale' => 'ru',
        ]);

        $this->actingAs($user)->postJson('/family-chronicles/events', [
            'title' => 'Переезд в Киев',
            'event_type' => 'relocation',
            'date_precision' => 'year',
            'occurred_year' => 2005,
            'place' => 'Киев',
            'latitude' => 50.4501,
            'longitude' => 30.5234,
            'confidence' => 'certain',
            'people' => [['id' => $person->id, 'role' => 'участник']],
        ])->assertCreated();

        $this->actingAs($user)
            ->getJson("/family-chronicles/research?person_id={$person->id}")
            ->assertOk()
            ->assertJsonPath('events.0.latitude', 50.4501)
            ->assertJsonPath('events.0.longitude', 30.5234);

        $this->actingAs($user)->postJson('/family-chronicles/events', [
            'title' => 'Неполная точка',
            'event_type' => 'other',
            'date_precision' => 'unknown',
            'latitude' => 50.4501,
            'confidence' => 'uncertain',
            'people' => [['id' => $person->id]],
        ])->assertUnprocessable()->assertJsonValidationErrors('longitude');
    }

    public function test_question_bank_is_large_and_avoids_future_life_stages(): void
    {
        $bank = new QuestionBank;
        $this->assertGreaterThanOrEqual(1000, count($bank->all()));

        $questionsForTeenager = $bank->availableFor((int) now()->format('Y') - 14);
        $this->assertNotEmpty($questionsForTeenager);
        $this->assertFalse(collect($questionsForTeenager)->contains('stage', 'age-19-25'));
        $this->assertTrue(collect($questionsForTeenager)->contains('stage', 'age-11-14'));
    }

    public function test_family_traditions_have_at_least_fifty_unique_questions(): void
    {
        $familyQuestions = collect((new QuestionBank)->all())
            ->where('category', 'family');

        $this->assertGreaterThanOrEqual(50, $familyQuestions->count());
        $this->assertSame($familyQuestions->count(), $familyQuestions->pluck('key')->unique()->count());
        $this->assertSame($familyQuestions->count(), $familyQuestions->pluck('text')->unique()->count());
    }

    public function test_expanded_life_themes_have_large_unique_question_sets(): void
    {
        $questions = collect((new QuestionBank)->all());

        foreach ([
            'daily-life' => 100,
            'relationships' => 80,
            'turning-points' => 90,
        ] as $category => $minimum) {
            $categoryQuestions = $questions->where('category', $category);

            $this->assertGreaterThanOrEqual($minimum, $categoryQuestions->count(), $category);
            $this->assertSame($categoryQuestions->count(), $categoryQuestions->pluck('key')->unique()->count(), $category);
            $this->assertSame($categoryQuestions->count(), $categoryQuestions->pluck('text')->unique()->count(), $category);
        }

        $this->assertSame($questions->count(), $questions->pluck('key')->unique()->count());
        $this->assertSame($questions->count(), $questions->pluck('text')->unique()->count());
    }

    public function test_profile_relatives_personalize_and_filter_questions_only_when_complete(): void
    {
        $user = User::factory()->create();
        $person = FamilyPerson::query()->create([
            'user_id' => $user->id,
            'name' => 'Людмила',
            'birth_date' => '1960-05-12',
            'birth_year' => 1960,
            'locale' => 'ru',
            'relatives_complete' => false,
        ]);

        $this->actingAs($user)->postJson("/family-chronicles/people/{$person->id}/relatives", [
            'relationship' => 'mother',
            'name' => 'Тамара',
        ])->assertCreated();

        $incompleteQuestions = collect($this->actingAs($user)
            ->getJson("/family-chronicles/state?person_id={$person->id}")
            ->assertOk()
            ->json('questions'));

        $this->assertTrue($incompleteQuestions->contains('key', 'relative-brother-game'));
        $this->assertStringContainsString(
            'мама по имени Тамара',
            (string) $incompleteQuestions->firstWhere('key', 'relative-mother-recipe')['text'],
        );

        $this->actingAs($user)->patchJson("/family-chronicles/people/{$person->id}", [
            'name' => 'Людмила',
            'birth_date' => '1960-05-12',
            'relationship' => 'мама',
            'gender' => 'female',
            'birth_place' => 'Харьков',
            'residence' => 'Киев',
            'occupation' => 'Инженер',
            'profile_notes' => 'Любит семейные фотографии.',
            'relatives_complete' => true,
        ])->assertOk()->assertJsonPath('person.relatives_complete', true);

        $completeResponse = $this->actingAs($user)
            ->getJson("/family-chronicles/state?person_id={$person->id}")
            ->assertOk()
            ->assertJsonPath('people.0.birth_place', 'Харьков')
            ->assertJsonPath('people.0.relatives.0.name', 'Тамара');
        $completeQuestions = collect($completeResponse->json('questions'));

        $this->assertFalse($completeQuestions->contains('key', 'relative-brother-game'));
        $this->assertTrue($completeQuestions->contains('key', 'relative-mother-recipe'));
        $this->assertStringContainsString(
            'Людмила',
            (string) $completeQuestions->firstWhere('key', 'relative-person-tradition')['text'],
        );
    }

    public function test_owner_can_link_people_and_receive_reciprocal_relationship_and_graph(): void
    {
        $user = User::factory()->create();
        $son = FamilyPerson::query()->create([
            'user_id' => $user->id,
            'name' => 'Алексей',
            'gender' => 'male',
            'locale' => 'ru',
            'relatives_complete' => true,
        ]);
        $mother = FamilyPerson::query()->create([
            'user_id' => $user->id,
            'name' => 'Мария',
            'gender' => 'female',
            'birth_year' => 1958,
            'locale' => 'ru',
        ]);

        $created = $this->actingAs($user)
            ->postJson("/family-chronicles/people/{$son->id}/relationships", [
                'related_person_id' => $mother->id,
                'relationship' => 'mother',
                'notes' => 'Биологическая мама',
            ])
            ->assertCreated()
            ->assertJsonPath('relationship.relationship', 'mother')
            ->assertJsonPath('relationship.related_person.name', 'Мария');
        $relationshipId = (int) $created->json('relationship.id');

        $this->assertDatabaseHas('family_relationships', [
            'id' => $relationshipId,
            'family_person_id' => $son->id,
            'related_person_id' => $mother->id,
            'relationship' => 'mother',
            'inverse_relationship' => 'son',
        ]);

        $sonState = $this->actingAs($user)
            ->getJson("/family-chronicles/state?person_id={$son->id}")
            ->assertOk()
            ->assertJsonPath('linked_relationships.0.relationship', 'mother')
            ->assertJsonPath('linked_relationships.0.related_person.name', 'Мария');
        $sonQuestions = collect($sonState->json('questions'));
        $this->assertStringContainsString(
            'мама по имени Мария',
            (string) $sonQuestions->firstWhere('key', 'relative-mother-recipe')['text'],
        );

        $this->actingAs($user)
            ->getJson("/family-chronicles/state?person_id={$mother->id}")
            ->assertOk()
            ->assertJsonPath('linked_relationships.0.relationship', 'son')
            ->assertJsonPath('linked_relationships.0.related_person.name', 'Алексей');

        $this->actingAs($user)
            ->getJson('/family-chronicles/graph')
            ->assertOk()
            ->assertJsonCount(2, 'nodes')
            ->assertJsonCount(1, 'edges')
            ->assertJsonPath('edges.0.relationship', 'mother')
            ->assertJsonPath('edges.0.inverse_relationship', 'son');

        $this->actingAs($user)
            ->patchJson("/family-chronicles/relationships/{$relationshipId}", [
                'perspective_person_id' => $mother->id,
                'relationship' => 'child',
                'notes' => 'Уточнённая связь',
            ])
            ->assertOk()
            ->assertJsonPath('relationship.relationship', 'child')
            ->assertJsonPath('relationship.notes', 'Уточнённая связь');

        $this->actingAs($user)
            ->deleteJson("/family-chronicles/relationships/{$relationshipId}")
            ->assertOk();
        $this->assertDatabaseMissing('family_relationships', ['id' => $relationshipId]);
    }

    public function test_relationships_reject_self_links_duplicates_and_cross_account_people(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $first = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'name' => 'Первый',
            'locale' => 'ru',
        ]);
        $second = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'name' => 'Второй',
            'locale' => 'ru',
        ]);
        $foreign = FamilyPerson::query()->create([
            'user_id' => $outsider->id,
            'name' => 'Чужой профиль',
            'locale' => 'ru',
        ]);

        $this->actingAs($owner)
            ->postJson("/family-chronicles/people/{$first->id}/relationships", [
                'related_person_id' => $first->id,
                'relationship' => 'sibling',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('related_person_id');

        $this->actingAs($owner)
            ->postJson("/family-chronicles/people/{$first->id}/relationships", [
                'related_person_id' => $foreign->id,
                'relationship' => 'sibling',
            ])
            ->assertNotFound();

        $this->actingAs($owner)
            ->postJson("/family-chronicles/people/{$first->id}/relationships", [
                'related_person_id' => $second->id,
                'relationship' => 'sibling',
            ])
            ->assertCreated();

        $this->actingAs($owner)
            ->postJson("/family-chronicles/people/{$second->id}/relationships", [
                'related_person_id' => $first->id,
                'relationship' => 'sibling',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('related_person_id');
    }

    public function test_owner_can_create_private_life_event_with_multiple_people(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $mother = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'name' => 'Мария',
            'locale' => 'ru',
        ]);
        $daughter = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'name' => 'Анна',
            'locale' => 'ru',
        ]);
        $foreign = FamilyPerson::query()->create([
            'user_id' => $outsider->id,
            'name' => 'Чужой человек',
            'locale' => 'ru',
        ]);

        $created = $this->actingAs($owner)->postJson('/family-chronicles/events', [
            'title' => 'Переезд в Киев',
            'event_type' => 'relocation',
            'occurred_on' => null,
            'occurred_year' => 1998,
            'date_precision' => 'approximate',
            'place' => 'Киев',
            'description' => 'Семья переехала вместе.',
            'confidence' => 'likely',
            'people' => [
                ['id' => $mother->id, 'role' => 'мама'],
                ['id' => $daughter->id, 'role' => 'дочь'],
            ],
        ])->assertCreated()
            ->assertJsonPath('event.title', 'Переезд в Киев')
            ->assertJsonPath('event.people.0.name', 'Мария')
            ->assertJsonCount(2, 'event.people');

        $eventId = (int) $created->json('event.id');
        $this->assertDatabaseHas('family_life_events', [
            'id' => $eventId,
            'user_id' => $owner->id,
            'occurred_year' => 1998,
        ]);
        $this->assertDatabaseCount('family_life_event_people', 2);

        $this->actingAs($owner)
            ->getJson("/family-chronicles/research?person_id={$daughter->id}")
            ->assertOk()
            ->assertJsonCount(1, 'events')
            ->assertJsonPath('events.0.id', $eventId);

        $this->actingAs($owner)
            ->getJson("/family-chronicles/research?person_id={$daughter->id}&q=Киев")
            ->assertOk()
            ->assertJsonCount(1, 'events');
        $this->actingAs($owner)
            ->getJson("/family-chronicles/research?person_id={$daughter->id}&q=Одесса")
            ->assertOk()
            ->assertJsonCount(0, 'events');

        $this->actingAs($outsider)
            ->getJson("/family-chronicles/research?person_id={$daughter->id}")
            ->assertNotFound();

        $this->actingAs($owner)->postJson('/family-chronicles/events', [
            'title' => 'Недопустимое событие',
            'event_type' => 'other',
            'date_precision' => 'unknown',
            'confidence' => 'uncertain',
            'people' => [['id' => $foreign->id]],
        ])->assertNotFound();
    }

    public function test_conflicting_claims_are_preserved_as_separate_versions(): void
    {
        $user = User::factory()->create();
        $person = FamilyPerson::query()->create([
            'user_id' => $user->id,
            'name' => 'Николай',
            'locale' => 'ru',
        ]);

        foreach ([
            ['statement' => 'Переезд произошёл в 1972 году.', 'confidence' => 'likely'],
            ['statement' => 'Переезд произошёл в 1974 году.', 'confidence' => 'disputed'],
        ] as $version) {
            $this->actingAs($user)->postJson('/family-chronicles/claims', [
                'subject_person_id' => $person->id,
                'author_person_id' => null,
                'family_life_event_id' => null,
                'topic' => 'Год переезда',
                'statement' => $version['statement'],
                'source_type' => 'testimony',
                'source_reference' => 'Семейный разговор',
                'confidence' => $version['confidence'],
                'status' => 'unverified',
            ])->assertCreated();
        }

        $this->assertDatabaseCount('family_claims', 2);
        $this->actingAs($user)
            ->getJson("/family-chronicles/research?person_id={$person->id}")
            ->assertOk()
            ->assertJsonCount(2, 'claims')
            ->assertJsonFragment(['statement' => 'Переезд произошёл в 1972 году.'])
            ->assertJsonFragment(['statement' => 'Переезд произошёл в 1974 году.']);
    }

    public function test_event_evidence_is_private_and_cannot_cross_accounts(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $ownerPerson = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'name' => 'Владелец истории',
            'locale' => 'ru',
        ]);
        $outsiderPerson = FamilyPerson::query()->create([
            'user_id' => $outsider->id,
            'name' => 'Другой пользователь',
            'locale' => 'ru',
        ]);
        $ownerAnswer = $this->createBiographyAnswer($owner, $ownerPerson);
        $outsiderAnswer = $this->createBiographyAnswer($outsider, $outsiderPerson);
        $ownerAttachment = $this->createBiographyAttachment($owner, $ownerAnswer, 'owner.pdf');
        $foreignAttachment = $this->createBiographyAttachment($outsider, $outsiderAnswer, 'foreign.pdf');
        $event = FamilyLifeEvent::query()->create([
            'user_id' => $owner->id,
            'title' => 'Семейное событие',
            'event_type' => 'other',
            'date_precision' => 'unknown',
            'confidence' => 'uncertain',
        ]);
        $event->people()->attach($ownerPerson->id, ['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->postJson("/family-chronicles/events/{$event->id}/attachments/{$ownerAttachment->id}")
            ->assertOk();
        $this->assertDatabaseHas('family_life_event_attachments', [
            'family_life_event_id' => $event->id,
            'biography_attachment_id' => $ownerAttachment->id,
        ]);

        $this->actingAs($owner)
            ->postJson("/family-chronicles/events/{$event->id}/attachments/{$foreignAttachment->id}")
            ->assertNotFound();
        $this->actingAs($outsider)
            ->deleteJson("/family-chronicles/events/{$event->id}/attachments/{$ownerAttachment->id}")
            ->assertNotFound();
    }

    public function test_private_biography_and_json_export_include_owned_story_only(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $person = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'name' => 'Елена',
            'birth_year' => 1948,
            'locale' => 'ru',
        ]);
        $answer = $this->createBiographyAnswer($owner, $person);
        $answer->update([
            'status' => 'answered',
            'text' => 'История, которая войдёт в биографию.',
            'answered_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get("/family-chronicles/people/{$person->id}/biography")
            ->assertOk()
            ->assertSee('Елена')
            ->assertSee('История, которая войдёт в биографию.');

        $export = $this->actingAs($owner)
            ->get("/family-chronicles/people/{$person->id}/exports/json")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8')
            ->assertJsonPath('schema_version', 1)
            ->assertJsonPath('person.name', 'Елена')
            ->assertJsonPath('answers.0.text', 'История, которая войдёт в биографию.');
        $this->assertStringContainsString('attachment;', (string) $export->headers->get('Content-Disposition'));

        $this->actingAs($outsider)
            ->get("/family-chronicles/people/{$person->id}/biography")
            ->assertNotFound();
        $this->actingAs($outsider)
            ->get("/family-chronicles/people/{$person->id}/exports/json")
            ->assertNotFound();
    }

    public function test_owner_can_export_connected_family_as_private_gedcom(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $son = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'name' => "Алексей\nРагимов",
            'birth_date' => '1988-04-03',
            'gender' => 'male',
            'birth_place' => 'Киев',
            'locale' => 'ru',
        ]);
        $mother = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'name' => 'Мария Рагимова',
            'birth_year' => 1960,
            'gender' => 'female',
            'locale' => 'ru',
        ]);
        FamilyRelationship::query()->create([
            'user_id' => $owner->id,
            'family_person_id' => $son->id,
            'related_person_id' => $mother->id,
            'pair_key' => FamilyRelationship::pairKey($son->id, $mother->id),
            'relationship' => 'mother',
            'inverse_relationship' => 'son',
        ]);

        $response = $this->actingAs($owner)
            ->get("/family-chronicles/people/{$son->id}/exports/gedcom")
            ->assertOk()
            ->assertHeader('Content-Type', 'text/vnd.gedcom; charset=UTF-8');

        $gedcom = (string) $response->getContent();
        $this->assertStringContainsString("0 HEAD\r\n", $gedcom);
        $this->assertStringContainsString("1 CHAR UTF-8\r\n", $gedcom);
        $this->assertStringContainsString("0 @I{$son->id}@ INDI\r\n", $gedcom);
        $this->assertStringContainsString('1 NAME Алексей Рагимов', $gedcom);
        $this->assertStringContainsString('2 DATE 03 APR 1988', $gedcom);
        $this->assertStringContainsString("1 WIFE @I{$mother->id}@", $gedcom);
        $this->assertStringContainsString("1 CHIL @I{$son->id}@", $gedcom);
        $this->assertStringEndsWith("0 TRLR\r\n", $gedcom);

        $this->actingAs($outsider)
            ->get("/family-chronicles/people/{$son->id}/exports/gedcom")
            ->assertNotFound();
    }

    public function test_owner_can_download_self_contained_archive_with_verified_originals(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $person = FamilyPerson::query()->create([
            'user_id' => $owner->id,
            'name' => 'Тамара',
            'birth_year' => 1955,
            'locale' => 'ru',
        ]);
        $answer = $this->createBiographyAnswer($owner, $person);
        $answer->update(['status' => 'answered', 'text' => 'Семейное воспоминание.']);
        $contents = 'original family photograph';
        $path = "family-chronicles/{$owner->id}/{$person->id}/photo.jpg";
        Storage::disk('local')->put($path, $contents);
        $attachment = BiographyAttachment::query()->create([
            'user_id' => $owner->id,
            'biography_answer_id' => $answer->id,
            'original_name' => 'Семейное фото.jpg',
            'path' => $path,
            'mime_type' => 'image/jpeg',
            'size' => strlen($contents),
            'sha256' => hash('sha256', $contents),
            'caption' => 'Подписанный оригинал',
        ]);

        $response = $this->actingAs($owner)
            ->get("/family-chronicles/people/{$person->id}/exports/archive")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/zip');

        $archivePath = $response->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($archivePath) === true);
        $this->assertNotFalse($zip->locateName('biography.html'));
        $this->assertNotFalse($zip->locateName('data/biography.json'));
        $this->assertNotFalse($zip->locateName('data/family-tree.ged'));
        $this->assertNotFalse($zip->locateName('README.txt'));
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertFalse($manifest['medical_records_included']);
        $mediaEntry = collect($manifest['entries'])->firstWhere('attachment_id', $attachment->id);
        $this->assertSame(hash('sha256', $contents), $mediaEntry['sha256']);
        $this->assertSame($contents, $zip->getFromName($mediaEntry['path']));
        $zip->close();

        $this->actingAs($outsider)
            ->get("/family-chronicles/people/{$person->id}/exports/archive")
            ->assertNotFound();
    }

    public function test_profile_locale_localizes_stable_metadata_and_discloses_russian_question_fallback(): void
    {
        $user = User::factory()->create();
        $person = FamilyPerson::query()->create([
            'user_id' => $user->id,
            'name' => 'Олена',
            'birth_year' => 1975,
            'locale' => 'uk',
        ]);

        $this->actingAs($user)
            ->getJson("/family-chronicles/state?person_id={$person->id}")
            ->assertOk()
            ->assertJsonPath('locale', 'uk')
            ->assertJsonPath('localization.interface', 'uk')
            ->assertJsonPath('localization.questions', 'ru')
            ->assertJsonPath('localization.fallback', 'ru')
            ->assertJsonPath('categories.roots', 'Походження та родовід')
            ->assertJsonPath('relationship_types.father', 'Тато');
    }

    private function createBiographyAnswer(User $user, FamilyPerson $person): BiographyAnswer
    {
        return BiographyAnswer::query()->create([
            'user_id' => $user->id,
            'family_person_id' => $person->id,
            'question_key' => (new QuestionBank)->all()[0]['key'],
            'status' => 'draft',
            'text' => 'Текст для вложения',
        ]);
    }

    private function createBiographyAttachment(
        User $user,
        BiographyAnswer $answer,
        string $name,
    ): BiographyAttachment {
        return BiographyAttachment::query()->create([
            'user_id' => $user->id,
            'biography_answer_id' => $answer->id,
            'original_name' => $name,
            'path' => "family-chronicles/{$name}",
            'mime_type' => 'application/pdf',
            'size' => 100,
        ]);
    }
}
