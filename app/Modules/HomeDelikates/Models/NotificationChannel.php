<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property bool $enabled
 * @property string|null $destination_id
 * @property list<string>|null $event_types
 */
class NotificationChannel extends Model
{
    protected $table = 'hd_notification_channels';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'event_types' => 'array',
            'settings' => 'array',
        ];
    }
}
