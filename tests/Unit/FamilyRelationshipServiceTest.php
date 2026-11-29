<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Services\FamilyRelationshipService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FamilyRelationshipServiceTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> */
    public static function inverseRelationships(): iterable
    {
        yield 'mother to son' => ['mother', 'male', 'son'];
        yield 'mother to daughter' => ['mother', 'female', 'daughter'];
        yield 'parent to neutral child' => ['parent', 'unspecified', 'child'];
        yield 'brother to sister' => ['brother', 'female', 'sister'];
        yield 'spouse is symmetric' => ['spouse', 'male', 'spouse'];
        yield 'daughter to mother' => ['daughter', 'female', 'mother'];
        yield 'grandfather to granddaughter' => ['grandfather', 'female', 'granddaughter'];
        yield 'grandson to grandparent' => ['grandson', 'unspecified', 'grandparent'];
        yield 'other remains other' => ['other', 'male', 'other'];
    }

    #[DataProvider('inverseRelationships')]
    public function test_inverse_relationship_is_deterministic(
        string $relationship,
        string $gender,
        string $expected,
    ): void {
        $person = new FamilyPerson(['gender' => $gender]);

        self::assertSame($expected, (new FamilyRelationshipService)->inverseFor($relationship, $person));
    }
}
