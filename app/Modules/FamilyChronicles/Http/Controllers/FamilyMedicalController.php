<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\FamilyChronicles\Models\FamilyMedicalRecord;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Services\FamilyWorkspaceAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FamilyMedicalController extends Controller
{
    /** @var array<string, string> */
    private const CATEGORIES = [
        'condition' => 'Заболевание или состояние',
        'allergy' => 'Аллергия',
        'medication' => 'Лекарство',
        'procedure' => 'Операция или процедура',
        'trait' => 'Наследственная особенность',
        'cause_of_death' => 'Причина смерти',
        'other' => 'Другое',
    ];

    /** @var array<string, string> */
    private const STATUSES = [
        'current' => 'Актуально',
        'resolved' => 'Завершено',
        'historical' => 'Историческая запись',
        'unknown' => 'Статус неизвестен',
    ];

    /** @var array<string, string> */
    private const CONFIDENCE = [
        'certain' => 'Подтверждено',
        'likely' => 'Вероятно',
        'uncertain' => 'Не проверено',
        'disputed' => 'Есть противоречия',
    ];

    public function __construct(private readonly FamilyWorkspaceAccess $access) {}

    public function index(Request $request, FamilyPerson $person): JsonResponse
    {
        abort_unless($this->access->canReadSensitivePerson($request->user(), $person), 404);
        $records = FamilyMedicalRecord::query()
            ->where('family_person_id', $person->id)
            ->when($person->user_id !== $request->user()->id, static fn ($query) => $query->where('visibility', 'workspace'))
            ->orderByRaw('year is null')
            ->orderBy('year')
            ->orderBy('id')
            ->get();

        return response()->json([
            'records' => $records,
            'categories' => self::CATEGORIES,
            'statuses' => self::STATUSES,
            'confidence_levels' => self::CONFIDENCE,
            'can_edit' => $this->access->canEditSensitivePerson($request->user(), $person),
        ]);
    }

    public function store(Request $request, FamilyPerson $person): JsonResponse
    {
        abort_unless($this->access->canEditSensitivePerson($request->user(), $person), 404);
        $validated = $this->validated($request);
        $record = FamilyMedicalRecord::query()->create([
            ...$validated,
            'user_id' => $person->user_id,
            'family_person_id' => $person->id,
        ]);

        return response()->json(['record' => $record], 201);
    }

    public function update(Request $request, FamilyMedicalRecord $record): JsonResponse
    {
        $record->load('person');
        abort_unless($this->access->canEditSensitivePerson($request->user(), $record->person), 404);
        $record->update($this->validated($request));

        return response()->json(['record' => $record->fresh()]);
    }

    public function destroy(Request $request, FamilyMedicalRecord $record): JsonResponse
    {
        $record->load('person');
        abort_unless($this->access->canEditSensitivePerson($request->user(), $record->person), 404);
        $record->delete();

        return response()->json(['message' => 'Медицинская запись удалена.']);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'title' => ['required', 'string', 'max:180'],
            'details' => ['nullable', 'string', 'max:20000'],
            'year' => ['nullable', 'integer', 'min:1700', 'max:'.now()->year],
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
            'visibility' => ['required', Rule::in(['private', 'workspace'])],
            'source_reference' => ['nullable', 'string', 'max:500'],
            'confidence' => ['required', Rule::in(array_keys(self::CONFIDENCE))],
        ]);
    }
}
