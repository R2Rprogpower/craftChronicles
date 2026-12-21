<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $attribute_id
 * @property string $name
 * @property string $slug
 */
class AttributeOption extends Model
{
    protected $table = 'hd_attribute_options';

    protected $guarded = [];

    /** @return BelongsTo<Attribute, $this> */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }
}
