<?php

declare(strict_types=1);

namespace App\Modules\Goals2027\Services;

use App\Modules\Goals2027\Models\GoalBoard;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GoalBoardService
{
    public const SLUG = 'goals-2027';

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        return [
            'categories' => [
                ['id' => 'personal', 'name' => 'Личная жизнь', 'color' => '#ff6b9a'],
                ['id' => 'science', 'name' => 'Наука', 'color' => '#58a6ff'],
                ['id' => 'creative', 'name' => 'Творчество', 'color' => '#b77cff'],
                ['id' => 'business', 'name' => 'Бизнес', 'color' => '#f3b43f'],
            ],
            'goals' => [],
        ];
    }

    public function get(): GoalBoard
    {
        return GoalBoard::query()->firstOrCreate(
            ['slug' => self::SLUG],
            ['payload' => $this->defaults(), 'revision' => 1],
        );
    }

    /** @param array<string, mixed> $payload */
    public function replace(array $payload, int $expectedRevision): GoalBoard
    {
        return DB::transaction(function () use ($payload, $expectedRevision): GoalBoard {
            $board = GoalBoard::query()->where('slug', self::SLUG)->lockForUpdate()->first() ?? $this->get();

            if ($board->revision !== $expectedRevision) {
                throw new RuntimeException('The goal board changed in another session.');
            }

            $board->payload = $payload;
            $board->revision++;
            $board->save();

            return $board->refresh();
        }, 3);
    }
}
