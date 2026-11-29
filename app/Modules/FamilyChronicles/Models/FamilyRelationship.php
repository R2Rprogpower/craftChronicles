<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One canonical edge between two people. The reverse meaning is stored in
 * `inverse_relationship`, so reciprocal views never require a duplicate row.
 *
 * @property int $id
 * @property int $user_id
 * @property int $family_person_id
 * @property int $related_person_id
 * @property string $pair_key
 * @property string $relationship
 * @property string $inverse_relationship
 * @property string|null $notes
 * @property-read FamilyPerson $person
 * @property-read FamilyPerson $relatedPerson
 */
class FamilyRelationship extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'family_person_id',
        'related_person_id',
        'pair_key',
        'relationship',
        'inverse_relationship',
        'notes',
    ];

    /** @return BelongsTo<FamilyPerson, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(FamilyPerson::class, 'family_person_id');
    }

    /** @return BelongsTo<FamilyPerson, $this> */
    public function relatedPerson(): BelongsTo
    {
        return $this->belongsTo(FamilyPerson::class, 'related_person_id');
    }

    public static function pairKey(int $firstPersonId, int $secondPersonId): string
    {
        $ids = [$firstPersonId, $secondPersonId];
        sort($ids, SORT_NUMERIC);

        return implode(':', $ids);
    }
}
