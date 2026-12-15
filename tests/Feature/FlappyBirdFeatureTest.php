<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class FlappyBirdFeatureTest extends TestCase
{
    public function test_flappy_bird_page_is_available(): void
    {
        $response = $this->get('/flappy-bird');

        $response
            ->assertOk()
            ->assertSee('Пять птиц — радужный полёт')
            ->assertSee('id="flappy-bird"', false);
    }
}
