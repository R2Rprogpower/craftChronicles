<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\FamilyChronicles\Models\BiographyAnswer;
use App\Modules\FamilyChronicles\Models\BiographyAttachment;
use App\Modules\FamilyChronicles\Models\BiographyDailyQuestion;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Models\FamilyRelationship;
use App\Modules\FamilyChronicles\Models\FamilyRelative;
use App\Modules\FamilyChronicles\Services\FamilyChroniclesLocalization;
use App\Modules\FamilyChronicles\Services\FamilyRelationshipService;
use App\Modules\FamilyChronicles\Services\QuestionBank;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FamilyChroniclesController extends Controller
{
    public function __construct(
        private readonly FamilyChroniclesLocalization $localization,
    ) {}

    /** @var array<string, string> */
    private const RELATIONSHIP_TYPES = [
        'mother' => 'Мама',
        'father' => 'Папа',
        'brother' => 'Брат',
        'sister' => 'Сестра',
        'spouse' => 'Супруг или супруга',
        'son' => 'Сын',
        'daughter' => 'Дочь',
        'grandmother' => 'Бабушка',
        'grandfather' => 'Дедушка',
        'other' => 'Другой родственник',
    ];

    public function index(QuestionBank $questions): View
    {
        return view('family-chronicles.index', [
            'questionCount' => count($questions->all()),
        ]);
    }

    public function state(
        Request $request,
        QuestionBank $bank,
    ): JsonResponse {
        $request->validate([
            'person_id' => ['nullable', 'integer'],
        ]);

        /** @var Collection<int, FamilyPerson> $people */
        $people = FamilyPerson::query()
            ->with('relatives')
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get();

        /** @var FamilyPerson|null $person */
        $person = null;
        if ($request->filled('person_id')) {
            $person = $people->firstWhere('id', $request->integer('person_id'));
            abort_if($person === null, 404);
        } elseif ($people->isNotEmpty()) {
            $person = $people->first();
        }

        if ($person === null) {
            $locale = $request->string('locale')->toString();
            $locale = in_array($locale, ['ru', 'uk', 'en'], true) ? $locale : 'ru';

            return response()->json([
                'people' => $people,
                'active_person_id' => null,
                'questions' => [],
                'answers' => [],
                'daily_question_key' => null,
                'locale' => $locale,
                'localization' => $this->localization->coverage($locale),
                'categories' => $this->localization->categories($locale, $bank->categories()),
                'stages' => $this->localization->stages($locale, $bank->stages()),
                'relationship_types' => $this->localization->relationships($locale, self::RELATIONSHIP_TYPES),
                'linked_relationship_types' => $this->localization->relationships($locale, FamilyRelationshipService::LABELS),
                'linked_relationships' => [],
                'progress' => ['answered' => 0, 'total' => 0, 'percent' => 0],
            ]);
        }

        $rawBirthDate = $person->getRawOriginal('birth_date');
        $locale = in_array($person->locale, ['ru', 'uk', 'en'], true) ? $person->locale : 'ru';
        $birthYear = is_string($rawBirthDate) && $rawBirthDate !== ''
            ? (int) substr($rawBirthDate, 0, 4)
            : $person->birth_year;
        $linkedRelationships = $this->relationshipsForPerson($request, $person);
        $profileRelatives = $person->relatives->map(static fn (FamilyRelative $relative): array => [
            'relationship' => $relative->relationship,
            'name' => $relative->name,
        ])->values()->all();
        foreach ($linkedRelationships as $relationship) {
            $profileRelatives[] = [
                'relationship' => $relationship['relationship'],
                'name' => $relationship['related_person']['name'],
            ];
        }

        $questions = $bank->availableForProfile(
            $birthYear,
            $profileRelatives,
            $person->relatives_complete,
            $person->name,
        );
        $questionKeys = array_column($questions, 'key');
        /** @var Collection<int, BiographyAnswer> $answers */
        $answers = BiographyAnswer::query()
            ->with('attachments')
            ->where('user_id', $request->user()->id)
            ->where('family_person_id', $person->id)
            ->whereIn('question_key', $questionKeys)
            ->get();

        $answeredKeys = $answers->where('status', 'answered')->pluck('question_key')->all();
        $daily = $this->dailyQuestion($request, $person, $questions, $answeredKeys);
        $answered = count($answeredKeys);
        $total = count($questions);

        return response()->json([
            'people' => $people,
            'active_person_id' => $person->id,
            'questions' => $questions,
            'answers' => $answers->mapWithKeys(fn (BiographyAnswer $answer): array => [
                $answer->question_key => $this->answerPayload($answer),
            ]),
            'daily_question_key' => $daily?->question_key,
            'locale' => $locale,
            'localization' => $this->localization->coverage($locale),
            'categories' => $this->localization->categories($locale, $bank->categories()),
            'stages' => $this->localization->stages($locale, $bank->stages()),
            'relationship_types' => $this->localization->relationships($locale, self::RELATIONSHIP_TYPES),
            'linked_relationship_types' => $this->localization->relationships($locale, FamilyRelationshipService::LABELS),
            'linked_relationships' => $linkedRelationships,
            'progress' => [
                'answered' => $answered,
                'total' => $total,
                'percent' => $total === 0 ? 0 : (int) round(($answered / $total) * 100),
            ],
        ]);
    }

    public function storePerson(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'birth_year' => ['nullable', 'integer', 'min:1900', 'max:'.now()->year],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'relationship' => ['nullable', 'string', 'max:80'],
            'gender' => ['nullable', Rule::in(['female', 'male', 'other', 'unspecified'])],
            'birth_place' => ['nullable', 'string', 'max:160'],
            'residence' => ['nullable', 'string', 'max:160'],
            'occupation' => ['nullable', 'string', 'max:160'],
            'profile_notes' => ['nullable', 'string', 'max:5000'],
            'relatives_complete' => ['nullable', 'boolean'],
            'locale' => ['nullable', Rule::in(['ru', 'uk', 'en'])],
        ]);

        if (! empty($validated['birth_date'])) {
            $validated['birth_year'] = (int) substr($validated['birth_date'], 0, 4);
        }

        $person = FamilyPerson::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
            'locale' => $validated['locale'] ?? 'ru',
            'relatives_complete' => $validated['relatives_complete'] ?? false,
        ]);

        $person->load('relatives');

        return response()->json(['person' => $person], 201);
    }

    public function updatePerson(Request $request, FamilyPerson $person): JsonResponse
    {
        abort_unless($person->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'relationship' => ['nullable', 'string', 'max:80'],
            'gender' => ['nullable', Rule::in(['female', 'male', 'other', 'unspecified'])],
            'birth_place' => ['nullable', 'string', 'max:160'],
            'residence' => ['nullable', 'string', 'max:160'],
            'occupation' => ['nullable', 'string', 'max:160'],
            'profile_notes' => ['nullable', 'string', 'max:5000'],
            'locale' => ['nullable', Rule::in(['ru', 'uk', 'en'])],
            'relatives_complete' => ['required', 'boolean'],
        ]);

        $validated['birth_year'] = ! empty($validated['birth_date'])
            ? (int) substr($validated['birth_date'], 0, 4)
            : $person->birth_year;

        $person->update($validated);
        $person->load('relatives');

        return response()->json(['person' => $person]);
    }

    public function storeRelative(Request $request, FamilyPerson $person): JsonResponse
    {
        abort_unless($person->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'relationship' => ['required', Rule::in(array_keys(self::RELATIONSHIP_TYPES))],
            'name' => ['nullable', 'string', 'max:120'],
            'birth_year' => ['nullable', 'integer', 'min:1850', 'max:'.now()->year],
        ]);

        $relative = FamilyRelative::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
            'family_person_id' => $person->id,
        ]);

        return response()->json(['relative' => $relative], 201);
    }

    public function destroyRelative(Request $request, FamilyRelative $relative): JsonResponse
    {
        abort_unless($relative->user_id === $request->user()->id, 404);
        $relative->delete();

        return response()->json(['message' => 'Родственник удалён']);
    }

    public function storeRelationship(
        Request $request,
        FamilyPerson $person,
        FamilyRelationshipService $relationshipService,
    ): JsonResponse {
        abort_unless($person->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'related_person_id' => ['required', 'integer'],
            'relationship' => ['required', Rule::in(array_keys(FamilyRelationshipService::LABELS))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $relatedPerson = $this->ownedPerson($request, (int) $validated['related_person_id']);
        if ($relatedPerson->id === $person->id) {
            throw ValidationException::withMessages([
                'related_person_id' => 'Нельзя связать человека с самим собой.',
            ]);
        }

        $pairKey = FamilyRelationship::pairKey($person->id, $relatedPerson->id);
        if (FamilyRelationship::query()->where('user_id', $request->user()->id)->where('pair_key', $pairKey)->exists()) {
            throw ValidationException::withMessages([
                'related_person_id' => 'Эти люди уже связаны. Удалите или измените существующую связь.',
            ]);
        }

        $relationship = FamilyRelationship::query()->create([
            'user_id' => $request->user()->id,
            'family_person_id' => $person->id,
            'related_person_id' => $relatedPerson->id,
            'pair_key' => $pairKey,
            'relationship' => $validated['relationship'],
            'inverse_relationship' => $relationshipService->inverseFor($validated['relationship'], $person),
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'relationship' => $this->relationshipPayload($relationship->load(['person', 'relatedPerson']), $person->id),
        ], 201);
    }

    public function updateRelationship(
        Request $request,
        FamilyRelationship $relationship,
        FamilyRelationshipService $relationshipService,
    ): JsonResponse {
        abort_unless($relationship->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'perspective_person_id' => ['required', 'integer'],
            'relationship' => ['required', Rule::in(array_keys(FamilyRelationshipService::LABELS))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $perspectiveId = (int) $validated['perspective_person_id'];
        abort_unless(in_array($perspectiveId, [$relationship->family_person_id, $relationship->related_person_id], true), 404);

        $relationship->load(['person', 'relatedPerson']);
        if ($perspectiveId === $relationship->family_person_id) {
            $direct = $validated['relationship'];
            $inverse = $relationshipService->inverseFor($direct, $relationship->person);
        } else {
            $inverse = $validated['relationship'];
            $direct = $relationshipService->inverseFor($inverse, $relationship->relatedPerson);
        }

        $relationship->update([
            'relationship' => $direct,
            'inverse_relationship' => $inverse,
            'notes' => $validated['notes'] ?? null,
        ]);
        $relationship->refresh()->load(['person', 'relatedPerson']);

        return response()->json([
            'relationship' => $this->relationshipPayload($relationship, $perspectiveId),
        ]);
    }

    public function destroyRelationship(Request $request, FamilyRelationship $relationship): JsonResponse
    {
        abort_unless($relationship->user_id === $request->user()->id, 404);
        $relationship->delete();

        return response()->json(['message' => 'Связь удалена']);
    }

    public function graph(Request $request): JsonResponse
    {
        /** @var Collection<int, FamilyPerson> $people */
        $people = FamilyPerson::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get();
        /** @var Collection<int, FamilyRelationship> $relationships */
        $relationships = FamilyRelationship::query()
            ->with(['person', 'relatedPerson'])
            ->where('user_id', $request->user()->id)
            ->orderBy('id')
            ->get();

        return response()->json([
            'nodes' => $people->map(static fn (FamilyPerson $person): array => [
                'id' => $person->id,
                'name' => $person->name,
                'birth_year' => $person->birth_year,
                'gender' => $person->gender,
            ])->values(),
            'edges' => $relationships->map(fn (FamilyRelationship $relationship): array => [
                'id' => $relationship->id,
                'from' => $relationship->family_person_id,
                'to' => $relationship->related_person_id,
                'relationship' => $relationship->relationship,
                'relationship_label' => FamilyRelationshipService::LABELS[$relationship->relationship],
                'inverse_relationship' => $relationship->inverse_relationship,
                'inverse_relationship_label' => FamilyRelationshipService::LABELS[$relationship->inverse_relationship],
                'notes' => $relationship->notes,
            ])->values(),
        ]);
    }

    public function storeAnswer(Request $request, QuestionBank $bank): JsonResponse
    {
        $validated = $request->validate([
            'person_id' => ['required', 'integer'],
            'question_key' => ['required', 'string', 'max:120'],
            'status' => ['required', Rule::in(['draft', 'answered', 'skipped', 'deferred'])],
            'text' => ['nullable', 'string', 'max:100000'],
        ]);

        $person = $this->ownedPerson($request, (int) $validated['person_id']);
        if ($bank->find($validated['question_key']) === null) {
            throw ValidationException::withMessages(['question_key' => 'Неизвестный вопрос.']);
        }

        $answer = BiographyAnswer::query()->updateOrCreate(
            [
                'family_person_id' => $person->id,
                'question_key' => $validated['question_key'],
            ],
            [
                'user_id' => $request->user()->id,
                'status' => $validated['status'],
                'text' => $validated['text'] ?? null,
                'answered_at' => $validated['status'] === 'answered' ? now() : null,
            ],
        );

        $answer->load('attachments');

        return response()->json([
            'message' => $validated['status'] === 'draft' ? 'Черновик сохранён' : 'Ответ сохранён',
            'answer' => $this->answerPayload($answer),
        ]);
    }

    public function storeAttachment(Request $request, BiographyAnswer $answer): JsonResponse
    {
        $this->assertOwnedAnswer($request, $answer);
        $validated = $request->validate([
            'upload_token' => ['nullable', 'uuid'],
            'file' => [
                'required',
                'file',
                'max:51200',
                'mimetypes:image/jpeg,image/png,image/webp,audio/mpeg,audio/wav,audio/ogg,audio/webm,audio/mp4,audio/x-m4a,video/mp4,video/webm,video/quicktime,application/pdf',
            ],
            'caption' => ['nullable', 'string', 'max:500'],
        ]);

        if (! empty($validated['upload_token'])) {
            $existing = BiographyAttachment::query()
                ->where('user_id', $request->user()->id)
                ->where('biography_answer_id', $answer->id)
                ->where('upload_token', $validated['upload_token'])
                ->first();
            if ($existing !== null) {
                return response()->json([
                    'attachment' => $this->attachmentPayload($existing),
                    'replayed' => true,
                ]);
            }
        }

        $file = $validated['file'];
        $sha256 = hash_file('sha256', $file->getRealPath());
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $path = $file->storeAs(
            "family-chronicles/{$request->user()->id}/{$answer->family_person_id}",
            Str::uuid()->toString().".{$extension}",
            'local',
        );

        $attachment = BiographyAttachment::query()->create([
            'user_id' => $request->user()->id,
            'biography_answer_id' => $answer->id,
            'upload_token' => $validated['upload_token'] ?? null,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime_type' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'sha256' => $sha256,
            'caption' => $validated['caption'] ?? null,
        ]);

        return response()->json(['attachment' => $this->attachmentPayload($attachment)], 201);
    }

    public function destroyAttachment(Request $request, BiographyAttachment $attachment): JsonResponse
    {
        abort_unless($attachment->user_id === $request->user()->id, 404);
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        $disk->delete($attachment->path);
        $attachment->delete();

        return response()->json(['message' => 'Файл удалён']);
    }

    public function updateAttachment(Request $request, BiographyAttachment $attachment): JsonResponse
    {
        abort_unless($attachment->user_id === $request->user()->id, 404);
        $validated = $request->validate([
            'caption' => ['nullable', 'string', 'max:500'],
        ]);
        $attachment->update([
            'caption' => isset($validated['caption']) && trim($validated['caption']) !== ''
                ? trim($validated['caption'])
                : null,
        ]);

        return response()->json([
            'message' => 'Описание файла сохранено',
            'attachment' => $this->attachmentPayload($attachment),
        ]);
    }

    public function downloadAttachment(Request $request, BiographyAttachment $attachment): StreamedResponse
    {
        abort_unless($attachment->user_id === $request->user()->id, 404);
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->path), 404);
        if ($attachment->sha256 !== null) {
            $actualChecksum = hash_file('sha256', $disk->path($attachment->path));
            abort_if(! hash_equals($attachment->sha256, $actualChecksum), 409, 'Контрольная сумма файла не совпадает.');
        }

        return $disk->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function relationshipsForPerson(Request $request, FamilyPerson $person): array
    {
        /** @var Collection<int, FamilyRelationship> $relationships */
        $relationships = FamilyRelationship::query()
            ->with(['person', 'relatedPerson'])
            ->where('user_id', $request->user()->id)
            ->where(static function ($query) use ($person): void {
                $query->where('family_person_id', $person->id)
                    ->orWhere('related_person_id', $person->id);
            })
            ->orderBy('id')
            ->get();

        return $relationships
            ->map(fn (FamilyRelationship $relationship): array => $this->relationshipPayload($relationship, $person->id))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function relationshipPayload(FamilyRelationship $relationship, int $perspectivePersonId): array
    {
        $isDirect = $relationship->family_person_id === $perspectivePersonId;
        $relatedPerson = $isDirect ? $relationship->relatedPerson : $relationship->person;
        $effectiveRelationship = $isDirect ? $relationship->relationship : $relationship->inverse_relationship;

        return [
            'id' => $relationship->id,
            'person_id' => $perspectivePersonId,
            'related_person_id' => $relatedPerson->id,
            'relationship' => $effectiveRelationship,
            'relationship_label' => FamilyRelationshipService::LABELS[$effectiveRelationship],
            'notes' => $relationship->notes,
            'related_person' => [
                'id' => $relatedPerson->id,
                'name' => $relatedPerson->name,
                'birth_year' => $relatedPerson->birth_year,
                'gender' => $relatedPerson->gender,
            ],
        ];
    }

    private function ownedPerson(Request $request, int $personId): FamilyPerson
    {
        return FamilyPerson::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($personId);
    }

    private function assertOwnedAnswer(Request $request, BiographyAnswer $answer): void
    {
        abort_unless($answer->user_id === $request->user()->id, 404);
    }

    /** @param list<array{key:string, category:string, category_label:string, stage:string, stage_label:string, text:string, requires:list<string>}> $questions
     * @param  list<string>  $answeredKeys
     */
    private function dailyQuestion(Request $request, FamilyPerson $person, array $questions, array $answeredKeys): ?BiographyDailyQuestion
    {
        if ($questions === []) {
            return null;
        }

        $date = now()->toDateString();
        /** @var BiographyDailyQuestion|null $existing */
        $existing = BiographyDailyQuestion::query()
            ->where('user_id', $request->user()->id)
            ->where('family_person_id', $person->id)
            ->whereDate('question_date', $date)
            ->first();

        if ($existing !== null && in_array($existing->question_key, array_column($questions, 'key'), true)) {
            return $existing;
        }

        $existing?->delete();

        $candidates = array_values(array_filter(
            $questions,
            static fn (array $question): bool => ! in_array($question['key'], $answeredKeys, true),
        ));
        if ($candidates === []) {
            $candidates = $questions;
        }

        $seed = sprintf('%s:%d:%d', $date, $request->user()->id, $person->id);
        $index = abs((int) crc32($seed)) % count($candidates);

        return BiographyDailyQuestion::query()->create([
            'user_id' => $request->user()->id,
            'family_person_id' => $person->id,
            'question_date' => $date,
            'question_key' => $candidates[$index]['key'],
        ]);
    }

    /** @return array<string, mixed> */
    private function answerPayload(BiographyAnswer $answer): array
    {
        return [
            'id' => $answer->id,
            'question_key' => $answer->question_key,
            'status' => $answer->status,
            'text' => $answer->text ?? '',
            'updated_at' => $answer->updated_at?->toIso8601String(),
            'attachments' => $answer->attachments->map(fn (BiographyAttachment $attachment): array => $this->attachmentPayload($attachment))->values(),
        ];
    }

    /** @return array<string, mixed> */
    private function attachmentPayload(BiographyAttachment $attachment): array
    {
        return [
            'id' => $attachment->id,
            'name' => $attachment->original_name,
            'mime_type' => $attachment->mime_type,
            'size' => $attachment->size,
            'sha256' => $attachment->sha256,
            'caption' => $attachment->caption,
            'download_url' => route('family-chronicles.attachments.download', $attachment, false),
        ];
    }
}
