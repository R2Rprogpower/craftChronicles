<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $family_person_id
 * @property string $category
 * @property string $title
 * @property string|null $details
 * @property int|null $year
 * @property string $status
 * @property string $visibility
 * @property string|null $source_reference
 * @property string $confidence
 * @property-read FamilyPerson $person
 */
class FamilyMedicalRecord extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id', 'family_person_id', 'category', 'title', 'details', 'year',
        'status', 'visibility', 'source_reference', 'confidence',
    ];

    protected function casts(): array
    {
        return ['year' => 'integer'];
    }

    /** @return BelongsTo<FamilyPerson, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(FamilyPerson::class, 'family_person_id');
    }
}
