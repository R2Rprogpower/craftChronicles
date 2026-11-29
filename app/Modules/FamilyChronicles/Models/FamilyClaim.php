<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $subject_person_id
 * @property int|null $author_person_id
 * @property int|null $family_life_event_id
 * @property string $topic
 * @property string $statement
 * @property string $source_type
 * @property string|null $source_reference
 * @property string $confidence
 * @property string $status
 * @property-read FamilyPerson $subject
 * @property-read FamilyPerson|null $author
 * @property-read FamilyLifeEvent|null $lifeEvent
 */
class FamilyClaim extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'subject_person_id',
        'author_person_id',
        'family_life_event_id',
        'topic',
        'statement',
        'source_type',
        'source_reference',
        'confidence',
        'status',
    ];

    /** @return BelongsTo<FamilyPerson, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(FamilyPerson::class, 'subject_person_id');
    }

    /** @return BelongsTo<FamilyPerson, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(FamilyPerson::class, 'author_person_id');
    }

    /** @return BelongsTo<FamilyLifeEvent, $this> */
    public function lifeEvent(): BelongsTo
    {
        return $this->belongsTo(FamilyLifeEvent::class, 'family_life_event_id');
    }
}
