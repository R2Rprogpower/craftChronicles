<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class PashaVoronaFeatureTest extends TestCase
{
    public function test_pasha_vorona_game_page_is_available(): void
    {
        $this->get('/pashavorona')
            ->assertOk()
            ->assertSee('Паша Ворона — чемпион подъезда')
            ->assertSee('id="pasha-vorona"', false);
    }
}
