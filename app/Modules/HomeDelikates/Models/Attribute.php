<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $is_filterable
 * @property-read \Illuminate\Database\Eloquent\Collection<int, AttributeOption> $options
 */
class Attribute extends Model
{
    protected $table = 'hd_attributes';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_filterable' => 'boolean'];
    }

    /** @return HasMany<AttributeOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(AttributeOption::class);
    }
}
