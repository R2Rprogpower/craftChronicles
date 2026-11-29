<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\FamilyChronicles\Services\QuestionBank;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class QuestionBankScaleTest extends TestCase
{
    #[Test]
    public function it_contains_more_than_one_thousand_stable_unique_questions(): void
    {
        $questions = (new QuestionBank)->all();

        $this->assertGreaterThanOrEqual(1000, count($questions));
        $this->assertSame(count($questions), count(array_unique(array_column($questions, 'key'))));
        $this->assertSame(count($questions), count(array_unique(array_column($questions, 'text'))));
    }

    #[Test]
    public function every_question_has_three_stable_follow_ups(): void
    {
        foreach ((new QuestionBank)->all() as $question) {
            $this->assertCount(3, $question['follow_ups'], $question['key']);
            $this->assertSame(
                count($question['follow_ups']),
                count(array_unique(array_column($question['follow_ups'], 'key'))),
                $question['key'],
            );
        }
    }
}
