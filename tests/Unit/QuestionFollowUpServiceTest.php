<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\FamilyChronicles\Services\QuestionFollowUpService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class QuestionFollowUpServiceTest extends TestCase
{
    #[Test]
    public function it_returns_stable_unique_follow_ups_linked_to_the_question_key(): void
    {
        $service = new QuestionFollowUpService;

        $first = $service->forQuestion('family-test', 'family');
        $second = $service->forQuestion('family-test', 'family');

        $this->assertSame($first, $second);
        $this->assertCount(3, $first);
        $this->assertSame('family-test:follow-up:1', $first[0]['key']);
        $this->assertCount(3, array_unique(array_column($first, 'text')));
    }

    #[Test]
    public function it_falls_back_to_generic_templates_for_unknown_category(): void
    {
        $followUps = (new QuestionFollowUpService)->forQuestion('unknown-test', 'unknown');

        $this->assertCount(3, $followUps);
        $this->assertStringStartsWith('unknown-test:follow-up:', $followUps[2]['key']);
    }
}
