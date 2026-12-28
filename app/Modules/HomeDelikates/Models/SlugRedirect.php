<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $entity_type
 * @property int $entity_id
 * @property string $old_slug
 */
class SlugRedirect extends Model
{
    protected $table = 'hd_slug_redirects';

    protected $guarded = [];
}
