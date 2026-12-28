<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property string|null $email
 * @property bool $cod_restricted
 */
class Customer extends Model
{
    protected $table = 'hd_customers';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['phone_verified_at' => 'datetime', 'cod_restricted' => 'boolean'];
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
