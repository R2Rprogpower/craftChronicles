<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\FamilyChronicles\Services\FamilyChroniclesLocalization;
use PHPUnit\Framework\TestCase;

class FamilyChroniclesLocalizationTest extends TestCase
{
    public function test_localized_metadata_preserves_stable_keys_and_discloses_question_fallback(): void
    {
        $localization = new FamilyChroniclesLocalization;
        $russian = ['roots' => 'Происхождение', 'custom' => 'Пользовательская тема'];

        self::assertSame(['roots', 'custom'], array_keys($localization->categories('uk', $russian)));
        self::assertSame('Походження та родовід', $localization->categories('uk', $russian)['roots']);
        self::assertSame('Пользовательская тема', $localization->categories('en', $russian)['custom']);
        self::assertSame([
            'requested' => 'en',
            'interface' => 'en',
            'questions' => 'ru',
            'fallback' => 'ru',
        ], $localization->coverage('en'));
    }
}
