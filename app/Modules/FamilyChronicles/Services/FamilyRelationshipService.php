<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Services;

use App\Modules\FamilyChronicles\Models\FamilyPerson;

class FamilyRelationshipService
{
    /** @var array<string, string> */
    public const LABELS = [
        'mother' => 'Мама',
        'father' => 'Папа',
        'parent' => 'Родитель',
        'brother' => 'Брат',
        'sister' => 'Сестра',
        'sibling' => 'Брат или сестра',
        'spouse' => 'Супруг или супруга',
        'son' => 'Сын',
        'daughter' => 'Дочь',
        'child' => 'Ребёнок',
        'grandmother' => 'Бабушка',
        'grandfather' => 'Дедушка',
        'grandparent' => 'Бабушка или дедушка',
        'grandson' => 'Внук',
        'granddaughter' => 'Внучка',
        'grandchild' => 'Внук или внучка',
        'other' => 'Другая связь',
    ];

    public function inverseFor(string $relationship, FamilyPerson $person): string
    {
        return match ($relationship) {
            'mother', 'father', 'parent' => $this->gendered($person, 'son', 'daughter', 'child'),
            'brother', 'sister', 'sibling' => $this->gendered($person, 'brother', 'sister', 'sibling'),
            'spouse' => 'spouse',
            'son', 'daughter', 'child' => $this->gendered($person, 'father', 'mother', 'parent'),
            'grandmother', 'grandfather', 'grandparent' => $this->gendered($person, 'grandson', 'granddaughter', 'grandchild'),
            'grandson', 'granddaughter', 'grandchild' => $this->gendered($person, 'grandfather', 'grandmother', 'grandparent'),
            default => 'other',
        };
    }

    private function gendered(FamilyPerson $person, string $male, string $female, string $neutral): string
    {
        return match ($person->gender) {
            'male' => $male,
            'female' => $female,
            default => $neutral,
        };
    }
}
