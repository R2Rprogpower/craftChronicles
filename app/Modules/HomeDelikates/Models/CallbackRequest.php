<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property bool $wants_call
 * @property string|null $callback_phone
 * @property string $communication_channel
 * @property string $communication_recipient
 * @property string $status
 */
class CallbackRequest extends Model
{
    protected $table = 'hd_callback_requests';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['wants_call' => 'boolean'];
    }

    /** @return HasMany<NotificationOutbox, $this> */
    public function notifications(): HasMany
    {
        return $this->hasMany(NotificationOutbox::class, 'callback_request_id');
    }
}
