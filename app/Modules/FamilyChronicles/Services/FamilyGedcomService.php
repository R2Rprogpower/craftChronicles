<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Services;

use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Models\FamilyRelationship;
use Illuminate\Database\Eloquent\Collection;

final class FamilyGedcomService
{
    /** @var list<string> */
    private const PARENT_TYPES = ['mother', 'father', 'parent'];

    /** @var list<string> */
    private const CHILD_TYPES = ['son', 'daughter', 'child'];

    public function export(int $userId, FamilyPerson $root): string
    {
        /** @var Collection<int, FamilyRelationship> $allRelationships */
        $allRelationships = FamilyRelationship::query()
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get();

        $personIds = $this->connectedPersonIds($root->id, $allRelationships);
        /** @var Collection<int, FamilyPerson> $people */
        $people = FamilyPerson::query()
            ->where('user_id', $userId)
            ->whereIn('id', array_keys($personIds))
            ->orderBy('id')
            ->get();
        $relationships = $allRelationships
            ->filter(static fn (FamilyRelationship $relationship): bool => isset($personIds[$relationship->family_person_id], $personIds[$relationship->related_person_id]))
            ->values();

        $families = $this->families($relationships);
        $lines = [
            '0 HEAD',
            '1 SOUR FamilyChronicles',
            '2 NAME Family Chronicles',
            '1 GEDC',
            '2 VERS 5.5.1',
            '2 FORM LINEAGE-LINKED',
            '1 CHAR UTF-8',
            '1 LANG Russian',
        ];

        foreach ($people as $person) {
            $lines = [...$lines, ...$this->individualLines($person, $families, $relationships)];
        }
        foreach ($families as $family) {
            $lines = [...$lines, ...$this->familyLines($family, $people)];
        }
        $lines[] = '0 TRLR';

        return implode("\r\n", $lines)."\r\n";
    }

    /**
     * @param  Collection<int, FamilyRelationship>  $relationships
     * @return array<int, true>
     */
    private function connectedPersonIds(int $rootId, Collection $relationships): array
    {
        $ids = [$rootId => true];
        do {
            $changed = false;
            foreach ($relationships as $relationship) {
                $firstIncluded = isset($ids[$relationship->family_person_id]);
                $secondIncluded = isset($ids[$relationship->related_person_id]);
                if ($firstIncluded === $secondIncluded) {
                    continue;
                }

                $ids[$relationship->family_person_id] = true;
                $ids[$relationship->related_person_id] = true;
                $changed = true;
            }
        } while ($changed);

        return $ids;
    }

    /**
     * @param  Collection<int, FamilyRelationship>  $relationships
     * @return list<array{id: string, partners: list<int>, children: list<int>, relationship_id: int}>
     */
    private function families(Collection $relationships): array
    {
        $families = [];
        foreach ($relationships as $relationship) {
            $partners = [];
            $children = [];
            if ($relationship->relationship === 'spouse') {
                $partners = [$relationship->family_person_id, $relationship->related_person_id];
            } elseif (in_array($relationship->relationship, self::PARENT_TYPES, true)) {
                $partners = [$relationship->related_person_id];
                $children = [$relationship->family_person_id];
            } elseif (in_array($relationship->relationship, self::CHILD_TYPES, true)) {
                $partners = [$relationship->family_person_id];
                $children = [$relationship->related_person_id];
            } else {
                continue;
            }

            $families[] = [
                'id' => 'F'.$relationship->id,
                'partners' => $partners,
                'children' => $children,
                'relationship_id' => $relationship->id,
            ];
        }

        return $families;
    }

    /**
     * @param  list<array{id: string, partners: list<int>, children: list<int>, relationship_id: int}>  $families
     * @param  Collection<int, FamilyRelationship>  $relationships
     * @return list<string>
     */
    private function individualLines(FamilyPerson $person, array $families, Collection $relationships): array
    {
        $lines = [
            sprintf('0 @I%d@ INDI', $person->id),
            '1 NAME '.$this->clean($person->name),
            '1 SEX '.match ($person->gender) {
                'male' => 'M',
                'female' => 'F',
                default => 'U',
            },
        ];

        if ($person->birth_date !== null || $person->birth_year !== null || $person->birth_place !== null) {
            $lines[] = '1 BIRT';
            if ($person->birth_date !== null) {
                $lines[] = '2 DATE '.strtoupper($person->birth_date->format('d M Y'));
            } elseif ($person->birth_year !== null) {
                $lines[] = '2 DATE ABT '.$person->birth_year;
            }
            if ($person->birth_place !== null && trim($person->birth_place) !== '') {
                $lines[] = '2 PLAC '.$this->clean($person->birth_place);
            }
        }

        foreach ($families as $family) {
            if (in_array($person->id, $family['partners'], true)) {
                $lines[] = '1 FAMS @'.$family['id'].'@';
            }
            if (in_array($person->id, $family['children'], true)) {
                $lines[] = '1 FAMC @'.$family['id'].'@';
            }
        }
        foreach ($relationships as $relationship) {
            if ($relationship->family_person_id === $person->id) {
                $lines[] = sprintf('1 _REL @I%d@ %s', $relationship->related_person_id, strtoupper($relationship->relationship));
            } elseif ($relationship->related_person_id === $person->id) {
                $lines[] = sprintf('1 _REL @I%d@ %s', $relationship->family_person_id, strtoupper($relationship->inverse_relationship));
            }
        }

        if ($person->occupation !== null && trim($person->occupation) !== '') {
            $lines[] = '1 OCCU '.$this->clean($person->occupation);
        }
        if ($person->residence !== null && trim($person->residence) !== '') {
            $lines[] = '1 RESI';
            $lines[] = '2 PLAC '.$this->clean($person->residence);
        }

        return $lines;
    }

    /**
     * @param  array{id: string, partners: list<int>, children: list<int>, relationship_id: int}  $family
     * @param  Collection<int, FamilyPerson>  $people
     * @return list<string>
     */
    private function familyLines(array $family, Collection $people): array
    {
        $lines = ['0 @'.$family['id'].'@ FAM'];
        foreach ($family['partners'] as $partnerId) {
            $partner = $people->firstWhere('id', $partnerId);
            $tag = match ($partner?->gender) {
                'male' => 'HUSB',
                'female' => 'WIFE',
                default => '_PARTNER',
            };
            $lines[] = sprintf('1 %s @I%d@', $tag, $partnerId);
        }
        foreach ($family['children'] as $childId) {
            $lines[] = sprintf('1 CHIL @I%d@', $childId);
        }
        $lines[] = '1 _FCRID '.$family['relationship_id'];

        return $lines;
    }

    private function clean(string $value): string
    {
        return trim((string) preg_replace('/[\r\n\t]+/u', ' ', $value));
    }
}
