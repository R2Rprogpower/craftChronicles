<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\FamilyChronicles\Models\BiographyAttachment;
use App\Modules\FamilyChronicles\Models\FamilyClaim;
use App\Modules\FamilyChronicles\Models\FamilyLifeEvent;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Services\FamilyWorkspaceAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FamilyResearchController extends Controller
{
    public function __construct(private readonly FamilyWorkspaceAccess $workspaceAccess) {}

    /** @var array<string, string> */
    private const EVENT_TYPES = [
        'birth' => 'Рождение',
        'education' => 'Учёба',
        'work' => 'Работа',
        'relationship' => 'Отношения и семья',
        'relocation' => 'Переезд',
        'service' => 'Служба',
        'medical' => 'Здоровье и медицина',
        'loss' => 'Утрата',
        'achievement' => 'Достижение',
        'historical' => 'Историческое событие',
        'other' => 'Другое',
    ];

    /** @var array<string, string> */
    private const DATE_PRECISIONS = [
        'exact' => 'Точная дата',
        'month' => 'Месяц и год',
        'year' => 'Только год',
        'approximate' => 'Примерно',
        'unknown' => 'Дата неизвестна',
    ];

    /** @var array<string, string> */
    private const CONFIDENCE_LEVELS = [
        'certain' => 'Точно известно',
        'likely' => 'Скорее всего',
        'uncertain' => 'Не уверены',
        'disputed' => 'Есть противоречия',
    ];

    /** @var array<string, string> */
    private const SOURCE_TYPES = [
        'testimony' => 'Устный рассказ',
        'document' => 'Документ',
        'photo' => 'Фотография',
        'audio' => 'Аудиозапись',
        'video' => 'Видеозапись',
        'publication' => 'Публикация',
        'other' => 'Другой источник',
    ];

    /** @var array<string, string> */
    private const CLAIM_STATUSES = [
        'unverified' => 'Не проверено',
        'supported' => 'Подтверждается источниками',
        'disputed' => 'Оспаривается',
    ];

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'person_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $personId = $request->filled('person_id') ? $request->integer('person_id') : null;
        $search = mb_strtolower(trim((string) ($validated['q'] ?? '')));
        if ($personId !== null) {
            $this->readablePerson($request, $personId);
        }

        $accessiblePersonIds = $this->workspaceAccess->accessiblePeople($request->user())->pluck('id');

        /** @var Collection<int, FamilyLifeEvent> $events */
        $events = FamilyLifeEvent::query()
            ->with(['people', 'claims.author', 'attachments'])
            ->whereHas('people', static fn ($query) => $query->whereIn('family_people.id', $accessiblePersonIds))
            ->whereDoesntHave('people', static fn ($query) => $query->whereNotIn('family_people.id', $accessiblePersonIds))
            ->when($personId !== null, static fn ($query) => $query->whereHas(
                'people',
                static fn ($people) => $people->where('family_people.id', $personId),
            ))
            ->when($search !== '', static fn ($query) => $query->where(static function (Builder $query) use ($search): void {
                $needle = "%{$search}%";
                $query->whereRaw('lower(title) like ?', [$needle]);
                $query->orWhereRaw('lower(coalesce(place, \'\')) like ?', [$needle]);
                $query->orWhereRaw('lower(coalesce(description, \'\')) like ?', [$needle]);
                $query->orWhereHas('people', static fn ($people) => $people->whereRaw('lower(name) like ?', [$needle]));
                $query->orWhereHas('claims', static fn ($claims) => $claims
                    ->whereRaw('lower(topic) like ?', [$needle])
                    ->orWhereRaw('lower(statement) like ?', [$needle]));
            }))
            ->orderByRaw('occurred_year is null')
            ->orderBy('occurred_year')
            ->orderBy('occurred_on')
            ->orderBy('id')
            ->get();

        /** @var Collection<int, FamilyClaim> $claims */
        $claims = FamilyClaim::query()
            ->with(['subject', 'author', 'lifeEvent'])
            ->whereIn('subject_person_id', $accessiblePersonIds)
            ->where(static fn (Builder $query) => $query
                ->whereNull('author_person_id')
                ->orWhereIn('author_person_id', $accessiblePersonIds))
            ->when($personId !== null, static fn ($query) => $query->where('subject_person_id', $personId))
            ->when($search !== '', static fn ($query) => $query->where(static function (Builder $query) use ($search): void {
                $needle = "%{$search}%";
                $query->whereRaw('lower(topic) like ?', [$needle]);
                $query->orWhereRaw('lower(statement) like ?', [$needle]);
                $query->orWhereRaw('lower(coalesce(source_reference, \'\')) like ?', [$needle]);
                $query->orWhereHas('author', static fn ($author) => $author->whereRaw('lower(name) like ?', [$needle]));
            }))
            ->latest('id')
            ->get();

        /** @var Collection<int, BiographyAttachment> $attachments */
        $attachments = BiographyAttachment::query()
            ->whereHas('answer.person', static fn ($query) => $query->whereIn('family_people.id', $accessiblePersonIds))
            ->latest('id')
            ->limit(200)
            ->get();

        return response()->json([
            'events' => $events->map(fn (FamilyLifeEvent $event): array => $this->eventPayload($event))->values(),
            'claims' => $claims->map(fn (FamilyClaim $claim): array => $this->claimPayload($claim))->values(),
            'available_attachments' => $attachments->map(fn (BiographyAttachment $attachment): array => $this->attachmentPayload($attachment))->values(),
            'event_types' => self::EVENT_TYPES,
            'date_precisions' => self::DATE_PRECISIONS,
            'confidence_levels' => self::CONFIDENCE_LEVELS,
            'source_types' => self::SOURCE_TYPES,
            'claim_statuses' => self::CLAIM_STATUSES,
        ]);
    }

    public function storeEvent(Request $request): JsonResponse
    {
        $validated = $this->validatedEvent($request);
        $people = $this->validatedPeople($request, $validated['people']);

        /** @var FamilyLifeEvent $event */
        $event = DB::transaction(function () use ($validated, $people): FamilyLifeEvent {
            $event = FamilyLifeEvent::query()->create([
                ...$this->eventAttributes($validated),
                'user_id' => $people[array_key_first($people)]['user_id'],
            ]);
            $event->people()->sync($people);

            return $event;
        });

        return response()->json(['event' => $this->eventPayload($event->load(['people', 'claims.author', 'attachments']))], 201);
    }

    public function updateEvent(Request $request, FamilyLifeEvent $event): JsonResponse
    {
        $this->assertOwnedEvent($request, $event);
        $validated = $this->validatedEvent($request);
        $people = $this->validatedPeople($request, $validated['people']);

        DB::transaction(function () use ($event, $validated, $people): void {
            $event->update($this->eventAttributes($validated));
            $event->people()->sync($people);
        });

        return response()->json(['event' => $this->eventPayload($event->fresh(['people', 'claims.author', 'attachments']))]);
    }

    public function destroyEvent(Request $request, FamilyLifeEvent $event): JsonResponse
    {
        $this->assertOwnedEvent($request, $event);
        $event->delete();

        return response()->json(['message' => 'Событие удалено']);
    }

    public function storeClaim(Request $request): JsonResponse
    {
        $validated = $this->validatedClaim($request);
        $subject = $this->researchablePerson($request, (int) $validated['subject_person_id']);
        $author = ! empty($validated['author_person_id'])
            ? $this->readablePerson($request, (int) $validated['author_person_id'])
            : null;
        $event = ! empty($validated['family_life_event_id'])
            ? $this->ownedEvent($request, (int) $validated['family_life_event_id'])
            : null;

        $claim = FamilyClaim::query()->create([
            ...$validated,
            'user_id' => $subject->user_id,
            'subject_person_id' => $subject->id,
            'author_person_id' => $author?->id,
            'family_life_event_id' => $event?->id,
        ]);

        return response()->json(['claim' => $this->claimPayload($claim->load(['subject', 'author', 'lifeEvent']))], 201);
    }

    public function updateClaim(Request $request, FamilyClaim $claim): JsonResponse
    {
        $this->researchablePerson($request, $claim->subject_person_id);
        $validated = $this->validatedClaim($request);
        $this->researchablePerson($request, (int) $validated['subject_person_id']);
        if (! empty($validated['author_person_id'])) {
            $this->readablePerson($request, (int) $validated['author_person_id']);
        }
        if (! empty($validated['family_life_event_id'])) {
            $this->ownedEvent($request, (int) $validated['family_life_event_id']);
        }
        $claim->update($validated);

        return response()->json(['claim' => $this->claimPayload($claim->fresh(['subject', 'author', 'lifeEvent']))]);
    }

    public function destroyClaim(Request $request, FamilyClaim $claim): JsonResponse
    {
        $this->researchablePerson($request, $claim->subject_person_id);
        $claim->delete();

        return response()->json(['message' => 'Свидетельство удалено']);
    }

    public function attachEvidence(
        Request $request,
        FamilyLifeEvent $event,
        BiographyAttachment $attachment,
    ): JsonResponse {
        $this->assertOwnedEvent($request, $event);
        $attachment->load('answer.person');
        abort_unless($this->workspaceAccess->canReadPerson($request->user(), $attachment->answer->person), 404);
        $event->attachments()->syncWithoutDetaching([
            $attachment->id => ['user_id' => $event->user_id],
        ]);

        return response()->json(['message' => 'Файл привязан к событию']);
    }

    public function detachEvidence(
        Request $request,
        FamilyLifeEvent $event,
        BiographyAttachment $attachment,
    ): JsonResponse {
        $this->assertOwnedEvent($request, $event);
        $attachment->load('answer.person');
        abort_unless($this->workspaceAccess->canReadPerson($request->user(), $attachment->answer->person), 404);
        $event->attachments()->detach($attachment->id);

        return response()->json(['message' => 'Файл отвязан от события']);
    }

    /** @return array<string, mixed> */
    private function validatedEvent(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'event_type' => ['required', Rule::in(array_keys(self::EVENT_TYPES))],
            'occurred_on' => ['nullable', 'date'],
            'occurred_year' => ['nullable', 'integer', 'min:1700', 'max:'.now()->year],
            'date_precision' => ['required', Rule::in(array_keys(self::DATE_PRECISIONS))],
            'place' => ['nullable', 'string', 'max:180'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'description' => ['nullable', 'string', 'max:20000'],
            'confidence' => ['required', Rule::in(array_keys(self::CONFIDENCE_LEVELS))],
            'people' => ['required', 'array', 'min:1'],
            'people.*.id' => ['required', 'integer', 'distinct'],
            'people.*.role' => ['nullable', 'string', 'max:80'],
        ]);
    }

    /** @param array<string, mixed> $validated
     * @return array<string, mixed>
     */
    private function eventAttributes(array $validated): array
    {
        $occurredOn = $validated['occurred_on'] ?? null;
        $occurredYear = $occurredOn !== null
            ? (int) substr((string) $occurredOn, 0, 4)
            : ($validated['occurred_year'] ?? null);

        return [
            'title' => $validated['title'],
            'event_type' => $validated['event_type'],
            'occurred_on' => $occurredOn,
            'occurred_year' => $occurredYear,
            'date_precision' => $validated['date_precision'],
            'place' => $validated['place'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'description' => $validated['description'] ?? null,
            'confidence' => $validated['confidence'],
        ];
    }

    /** @param list<array{id:int, role?:string|null}> $people
     * @return array<int, array{user_id:int, role:string|null}>
     */
    private function validatedPeople(Request $request, array $people): array
    {
        $result = [];
        foreach ($people as $item) {
            $person = $this->researchablePerson($request, (int) $item['id']);
            $result[$person->id] = [
                'user_id' => $person->user_id,
                'role' => isset($item['role']) ? (string) $item['role'] : null,
            ];
        }

        return $result;
    }

    /** @return array<string, mixed> */
    private function validatedClaim(Request $request): array
    {
        return $request->validate([
            'subject_person_id' => ['required', 'integer'],
            'author_person_id' => ['nullable', 'integer'],
            'family_life_event_id' => ['nullable', 'integer'],
            'topic' => ['required', 'string', 'max:180'],
            'statement' => ['required', 'string', 'max:50000'],
            'source_type' => ['required', Rule::in(array_keys(self::SOURCE_TYPES))],
            'source_reference' => ['nullable', 'string', 'max:500'],
            'confidence' => ['required', Rule::in(array_keys(self::CONFIDENCE_LEVELS))],
            'status' => ['required', Rule::in(array_keys(self::CLAIM_STATUSES))],
        ]);
    }

    private function readablePerson(Request $request, int $personId): FamilyPerson
    {
        $person = FamilyPerson::query()->findOrFail($personId);
        abort_unless($this->workspaceAccess->canReadPerson($request->user(), $person), 404);

        return $person;
    }

    private function researchablePerson(Request $request, int $personId): FamilyPerson
    {
        $person = FamilyPerson::query()->findOrFail($personId);
        abort_unless($this->workspaceAccess->canResearchPerson($request->user(), $person), 404);

        return $person;
    }

    private function ownedEvent(Request $request, int $eventId): FamilyLifeEvent
    {
        $event = FamilyLifeEvent::query()->with('people')->findOrFail($eventId);
        $this->assertResearchableEvent($request, $event);

        return $event;
    }

    private function assertOwnedEvent(Request $request, FamilyLifeEvent $event): void
    {
        $this->assertResearchableEvent($request, $event);
    }

    private function assertResearchableEvent(Request $request, FamilyLifeEvent $event): void
    {
        $event->loadMissing('people');
        abort_unless($event->people->isNotEmpty(), 404);
        foreach ($event->people as $person) {
            abort_unless($this->workspaceAccess->canResearchPerson($request->user(), $person), 404);
        }
    }

    /** @return array<string, mixed> */
    private function eventPayload(FamilyLifeEvent $event): array
    {
        return [
            'id' => $event->id,
            'title' => $event->title,
            'event_type' => $event->event_type,
            'event_type_label' => self::EVENT_TYPES[$event->event_type],
            'occurred_on' => $event->occurred_on?->format('Y-m-d'),
            'occurred_year' => $event->occurred_year,
            'date_precision' => $event->date_precision,
            'date_precision_label' => self::DATE_PRECISIONS[$event->date_precision],
            'place' => $event->place,
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'description' => $event->description,
            'confidence' => $event->confidence,
            'confidence_label' => self::CONFIDENCE_LEVELS[$event->confidence],
            'people' => $event->people->map(fn (FamilyPerson $person): array => $this->eventPersonPayload($person))->values(),
            'claim_count' => $event->claims->count(),
            'attachments' => $event->attachments->map(fn (BiographyAttachment $attachment): array => $this->attachmentPayload($attachment))->values(),
        ];
    }

    /** @return array<string, mixed> */
    private function claimPayload(FamilyClaim $claim): array
    {
        return [
            'id' => $claim->id,
            'subject_person_id' => $claim->subject_person_id,
            'subject_name' => $claim->subject->name,
            'author_person_id' => $claim->author_person_id,
            'author_name' => $claim->author?->name,
            'family_life_event_id' => $claim->family_life_event_id,
            'topic' => $claim->topic,
            'statement' => $claim->statement,
            'source_type' => $claim->source_type,
            'source_type_label' => self::SOURCE_TYPES[$claim->source_type],
            'source_reference' => $claim->source_reference,
            'confidence' => $claim->confidence,
            'confidence_label' => self::CONFIDENCE_LEVELS[$claim->confidence],
            'status' => $claim->status,
            'status_label' => self::CLAIM_STATUSES[$claim->status],
        ];
    }

    /** @return array{id:int, name:string, role:string|null} */
    private function eventPersonPayload(FamilyPerson $person): array
    {
        $pivot = $person->getRelation('pivot');
        $role = $pivot instanceof Pivot ? $pivot->getAttribute('role') : null;

        return [
            'id' => $person->id,
            'name' => $person->name,
            'role' => is_string($role) && $role !== '' ? $role : null,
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
            'transcript' => $attachment->transcript,
            'transcript_language' => $attachment->transcript_language,
            'transcript_status' => $attachment->transcript_status,
            'download_url' => route('family-chronicles.attachments.download', $attachment, false),
        ];
    }
}
