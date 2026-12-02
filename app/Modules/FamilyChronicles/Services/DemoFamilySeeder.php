<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Services;

use App\Models\User;
use App\Modules\FamilyChronicles\Models\BiographyAnswer;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Models\FamilyRelationship;
use App\Modules\FamilyChronicles\Models\FamilyWorkspace;

final class DemoFamilySeeder
{
    /** @var list<array{name:string, first_name:string, last_name:string, relationship:string, relationship_key:string, gender:string, birth_year:int, birth_place:string, occupation:string, profile_notes:string}> */
    private const RELATIVES = [
        [
            'name' => 'Мира Доу',
            'first_name' => 'Мира',
            'last_name' => 'Доу',
            'relationship' => 'мама',
            'relationship_key' => 'mother',
            'gender' => 'female',
            'birth_year' => 1968,
            'birth_place' => 'Вымышленный город Северный',
            'occupation' => 'библиотекарь',
            'profile_notes' => 'Полностью вымышленный персонаж для демонстрации.',
        ],
        [
            'name' => 'Виктор Доу',
            'first_name' => 'Виктор',
            'last_name' => 'Доу',
            'relationship' => 'папа',
            'relationship_key' => 'father',
            'gender' => 'male',
            'birth_year' => 1966,
            'birth_place' => 'Вымышленный город Северный',
            'occupation' => 'инженер',
            'profile_notes' => 'Полностью вымышленный персонаж для демонстрации.',
        ],
        [
            'name' => 'Лина Доу',
            'first_name' => 'Лина',
            'last_name' => 'Доу',
            'relationship' => 'сестра',
            'relationship_key' => 'sister',
            'gender' => 'female',
            'birth_year' => 1998,
            'birth_place' => 'Вымышленный город Северный',
            'occupation' => 'иллюстратор',
            'profile_notes' => 'Полностью вымышленный персонаж для демонстрации.',
        ],
        [
            'name' => 'Тео Доу',
            'first_name' => 'Тео',
            'last_name' => 'Доу',
            'relationship' => 'дедушка',
            'relationship_key' => 'grandfather',
            'gender' => 'male',
            'birth_year' => 1941,
            'birth_place' => 'Вымышленный посёлок Озёрный',
            'occupation' => 'столяр',
            'profile_notes' => 'Полностью вымышленный персонаж для демонстрации.',
        ],
    ];

    /** @var array<string, string> */
    private const ANSWERS = [
        'roots-family-name' => 'Фамилия Доу в этой демонстрации придумана специально и не относится к реальным людям.',
        'roots-oldest-story' => 'По вымышленной семейной легенде Тео однажды построил лодку и назвал её «Северная звезда».',
        'childhood-first-memory' => 'Моё первое вымышленное воспоминание — бумажный змей над большим зелёным полем.',
        'childhood-home-sounds' => 'Дом запомнился тиканьем часов, шумом чайника и музыкой из старого радиоприёмника.',
        'family-celebrations' => 'Каждую осень семья устраивала вымышленный Праздник фонарей и готовила яблочный пирог.',
        'education-teacher' => 'Учительница госпожа Ларк научила меня сначала задавать вопросы, а потом искать ответы.',
        'relationships-first-friend' => 'Первого друга звали Сэм; мы придумывали карты несуществующих островов.',
        'work-first-money' => 'Первые условные деньги я заработал, помогая соседям раскрашивать вывеску книжной лавки.',
        'daily-weekend' => 'По выходным семья гуляла у вымышленного озера и выбирала одну историю для общего дневника.',
        'food-signature' => 'Главным семейным блюдом был вымышленный пирог с яблоками, мёдом и щепоткой корицы.',
    ];

    public function __construct(
        private readonly FamilyRelationshipService $relationshipService,
        private readonly QuestionBank $questions,
    ) {}

    public function seed(User $user, FamilyWorkspace $workspace): void
    {
        $owner = FamilyPerson::query()
            ->where('family_workspace_id', $workspace->id)
            ->where('linked_user_id', $user->id)
            ->firstOrFail();

        $owner->update([
            'name' => 'Алекс Доу',
            'first_name' => 'Алекс',
            'last_name' => 'Доу',
            'relationship' => 'Я',
            'gender' => 'male',
            'birth_year' => 1995,
            'birth_place' => 'Вымышленный город Северный',
            'occupation' => 'архивист историй',
            'profile_notes' => 'Полностью вымышленный владелец заполненной демонстрации.',
            'relatives_complete' => true,
        ]);

        $workspace->update([
            'name' => 'Семья Доу — демо',
            'description' => 'Полностью вымышленная заполненная демонстрация Family Chronicles.',
        ]);

        foreach (self::RELATIVES as $relativeData) {
            $relationshipKey = $relativeData['relationship_key'];
            unset($relativeData['relationship_key']);

            $relative = FamilyPerson::query()->create([
                ...$relativeData,
                'user_id' => $user->id,
                'family_workspace_id' => $workspace->id,
                'visibility' => 'workspace',
                'locale' => 'ru',
                'relatives_complete' => true,
            ]);

            FamilyRelationship::query()->create([
                'user_id' => $user->id,
                'family_person_id' => $owner->id,
                'related_person_id' => $relative->id,
                'pair_key' => FamilyRelationship::pairKey($owner->id, $relative->id),
                'relationship' => $relationshipKey,
                'inverse_relationship' => $this->relationshipService->inverseFor($relationshipKey, $owner),
                'notes' => 'Вымышленная связь для демонстрации.',
            ]);
        }

        foreach (self::ANSWERS as $questionKey => $text) {
            if ($this->questions->find($questionKey) === null) {
                continue;
            }

            BiographyAnswer::query()->create([
                'user_id' => $user->id,
                'family_person_id' => $owner->id,
                'question_key' => $questionKey,
                'status' => 'answered',
                'text' => $text,
                'answered_at' => now(),
            ]);
        }
    }
}
