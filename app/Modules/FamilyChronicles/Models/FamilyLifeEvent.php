<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $event_type
 * @property \Illuminate\Support\Carbon|null $occurred_on
 * @property int|null $occurred_year
 * @property string $date_precision
 * @property string|null $place
 * @property float|null $latitude
 * @property float|null $longitude
 * @property string|null $description
 * @property string $confidence
 * @property-read \Illuminate\Database\Eloquent\Collection<int, FamilyPerson> $people
 * @property-read \Illuminate\Database\Eloquent\Collection<int, FamilyClaim> $claims
 * @property-read \Illuminate\Database\Eloquent\Collection<int, BiographyAttachment> $attachments
 */
class FamilyLifeEvent extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'title',
        'event_type',
        'occurred_on',
        'occurred_year',
        'date_precision',
        'place',
        'latitude',
        'longitude',
        'description',
        'confidence',
    ];

    protected function casts(): array
    {
        return [
            'occurred_on' => 'date:Y-m-d',
            'occurred_year' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /** @return BelongsToMany<FamilyPerson, $this> */
    public function people(): BelongsToMany
    {
        $relation = $this->belongsToMany(FamilyPerson::class, 'family_life_event_people')
            ->withPivot(['user_id', 'role'])
            ->withTimestamps();

        return ! $this->exists
            ? $relation
            : $relation->withPivotValue('user_id', $this->user_id);
    }

    /** @return HasMany<FamilyClaim, $this> */
    public function claims(): HasMany
    {
        return $this->hasMany(FamilyClaim::class);
    }

    /** @return BelongsToMany<BiographyAttachment, $this> */
    public function attachments(): BelongsToMany
    {
        return $this->belongsToMany(BiographyAttachment::class, 'family_life_event_attachments')
            ->withTimestamps();
    }
}
