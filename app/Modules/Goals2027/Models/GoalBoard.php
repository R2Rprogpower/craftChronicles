<?php

declare(strict_types=1);

namespace App\Modules\Goals2027\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property array<string, mixed> $payload
 * @property int $revision
 * @property Carbon|null $updated_at
 */
class GoalBoard extends Model
{
    /** @var list<string> */
    protected $fillable = ['slug', 'payload', 'revision'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['payload' => 'array', 'revision' => 'integer'];
    }
}
