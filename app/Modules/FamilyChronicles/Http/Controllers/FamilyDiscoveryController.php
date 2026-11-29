<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\FamilyChronicles\Models\FamilyClaim;
use App\Modules\FamilyChronicles\Models\FamilyLifeEvent;
use App\Modules\FamilyChronicles\Models\FamilyMedicalRecord;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Models\FamilyRelationship;
use App\Modules\FamilyChronicles\Services\FamilyWorkspaceAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class FamilyDiscoveryController extends Controller
{
    public function __construct(private readonly FamilyWorkspaceAccess $access) {}

    public function index(Request $request): JsonResponse
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, FamilyPerson> $people */
        $people = $this->access->accessiblePeople($request->user())->orderBy('name')->get();
        $personIds = $people->pluck('id');
        /** @var \Illuminate\Database\Eloquent\Collection<int, FamilyRelationship> $relationships */
        $relationships = FamilyRelationship::query()
            ->whereIn('family_person_id', $personIds)
            ->whereIn('related_person_id', $personIds)
            ->get(['family_person_id', 'related_person_id']);
        $linkedIds = $relationships->flatMap(static fn (FamilyRelationship $relationship): array => [
            $relationship->family_person_id,
            $relationship->related_person_id,
        ])->unique();

        $events = FamilyLifeEvent::query()
            ->whereHas('people', static fn ($query) => $query->whereIn('family_people.id', $personIds))
            ->whereDoesntHave('people', static fn ($query) => $query->whereNotIn('family_people.id', $personIds))
            ->get();
        $places = $events->pluck('place')
            ->filter(static fn (?string $place): bool => $place !== null && trim($place) !== '')
            ->map(static fn (string $place): string => trim($place))
            ->countBy()
            ->sortDesc()
            ->take(12);

        /** @var \Illuminate\Database\Eloquent\Collection<int, FamilyClaim> $disputedClaims */
        $disputedClaims = FamilyClaim::query()
            ->with('subject:id,name')
            ->whereIn('subject_person_id', $personIds)
            ->where(static fn ($query) => $query->where('status', 'disputed')->orWhere('confidence', 'disputed'))
            ->latest('id')
            ->limit(30)
            ->get();

        return response()->json([
            'summary' => [
                'people' => $people->count(),
                'relationships' => $relationships->count(),
                'events' => $events->count(),
                'disputed_claims' => $disputedClaims->count(),
            ],
            'profile_gaps' => $people->map(fn (FamilyPerson $person): array => $this->profileGap($person))
                ->filter(static fn (array $gap): bool => $gap['missing'] !== [])
                ->values(),
            'isolated_people' => $people->reject(static fn (FamilyPerson $person): bool => $linkedIds->contains($person->id))
                ->map(static fn (FamilyPerson $person): array => ['id' => $person->id, 'name' => $person->name])
                ->values(),
            'frequent_places' => $places->map(static fn (int $count, string $place): array => [
                'place' => $place,
                'event_count' => $count,
            ])->values(),
            'disputed_claims' => $disputedClaims->map(static fn (FamilyClaim $claim): array => [
                'id' => $claim->id,
                'person_id' => $claim->subject_person_id,
                'person_name' => $claim->subject->name,
                'topic' => $claim->topic,
                'source_reference' => $claim->source_reference,
            ])->values(),
            'medical_patterns' => $this->medicalPatterns($request, $people),
            'medical_disclaimer' => 'Совпадения — только подсказки для исследования, а не диагноз или доказательство наследственности.',
        ]);
    }

    /** @return array{id:int,name:string,missing:list<string>} */
    private function profileGap(FamilyPerson $person): array
    {
        $missing = [];
        if ($person->birth_date === null && $person->birth_year === null) {
            $missing[] = 'дата рождения';
        }
        if ($person->birth_place === null || trim($person->birth_place) === '') {
            $missing[] = 'место рождения';
        }
        if (($person->death_date !== null || $person->death_year !== null)
            && ($person->death_place === null || trim($person->death_place) === '')) {
            $missing[] = 'место смерти';
        }

        return ['id' => $person->id, 'name' => $person->name, 'missing' => $missing];
    }

    /** @param Collection<int, FamilyPerson> $people
     * @return list<array{title:string,category:string,people:list<array{id:int,name:string}>}>
     */
    private function medicalPatterns(Request $request, Collection $people): array
    {
        /** @var array<string, array{title:string,category:string,people:array<int,array{id:int,name:string}>}> $groups */
        $groups = [];
        foreach ($people as $person) {
            if (! $this->access->canReadSensitivePerson($request->user(), $person)) {
                continue;
            }
            /** @var \Illuminate\Database\Eloquent\Collection<int, FamilyMedicalRecord> $personRecords */
            $personRecords = FamilyMedicalRecord::query()
                ->where('family_person_id', $person->id)
                ->when($person->user_id !== $request->user()->id, static fn ($query) => $query->where('visibility', 'workspace'))
                ->get();
            foreach ($personRecords as $record) {
                $key = mb_strtolower(trim($record->category.'|'.$record->title));
                $groups[$key] ??= [
                    'title' => $record->title,
                    'category' => $record->category,
                    'people' => [],
                ];
                $groups[$key]['people'][$person->id] = ['id' => $person->id, 'name' => $person->name];
            }
        }

        $patterns = [];
        foreach ($groups as $group) {
            if (count($group['people']) < 2) {
                continue;
            }
            $patterns[] = [
                'title' => $group['title'],
                'category' => $group['category'],
                'people' => array_values($group['people']),
            ];
        }

        return $patterns;
    }
}
