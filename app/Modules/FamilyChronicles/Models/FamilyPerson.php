<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $family_workspace_id
 * @property string $visibility
 * @property int|null $linked_user_id
 * @property string $name
 * @property string|null $first_name
 * @property string|null $middle_name
 * @property string|null $last_name
 * @property string|null $maiden_name
 * @property list<string>|null $previous_names
 * @property list<string>|null $alternative_names
 * @property int|null $birth_year
 * @property \Illuminate\Support\Carbon|null $birth_date
 * @property string|null $relationship
 * @property string|null $gender
 * @property string|null $birth_place
 * @property \Illuminate\Support\Carbon|null $death_date
 * @property int|null $death_year
 * @property string|null $death_place
 * @property string|null $burial_place
 * @property string|null $residence
 * @property string|null $occupation
 * @property list<string>|null $languages
 * @property string|null $citizenship
 * @property string|null $profile_notes
 * @property bool $relatives_complete
 * @property string $locale
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, BiographyAnswer> $answers
 * @property-read \Illuminate\Database\Eloquent\Collection<int, FamilyRelative> $relatives
 * @property-read FamilyWorkspace|null $workspace
 * @property-read \Illuminate\Database\Eloquent\Collection<int, FamilyRelationship> $relationships
 * @property-read \Illuminate\Database\Eloquent\Collection<int, FamilyRelationship> $inverseRelationships
 * @property-read \Illuminate\Database\Eloquent\Relations\Pivot|null $pivot
 */
class FamilyPerson extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'family_workspace_id',
        'visibility',
        'linked_user_id',
        'name',
        'first_name',
        'middle_name',
        'last_name',
        'maiden_name',
        'previous_names',
        'alternative_names',
        'birth_year',
        'birth_date',
        'relationship',
        'gender',
        'birth_place',
        'death_date',
        'death_year',
        'death_place',
        'burial_place',
        'residence',
        'occupation',
        'languages',
        'citizenship',
        'profile_notes',
        'relatives_complete',
        'locale',
    ];

    protected function casts(): array
    {
        return [
            'birth_year' => 'integer',
            'birth_date' => 'date:Y-m-d',
            'death_date' => 'date:Y-m-d',
            'death_year' => 'integer',
            'previous_names' => 'array',
            'alternative_names' => 'array',
            'languages' => 'array',
            'relatives_complete' => 'boolean',
        ];
    }

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** @return BelongsTo<FamilyWorkspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(FamilyWorkspace::class, 'family_workspace_id');
    }

    /** @return HasMany<BiographyAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(BiographyAnswer::class);
    }

    /** @return HasMany<FamilyRelative, $this> */
    public function relatives(): HasMany
    {
        return $this->hasMany(FamilyRelative::class);
    }

    /** @return HasMany<FamilyRelationship, $this> */
    public function relationships(): HasMany
    {
        return $this->hasMany(FamilyRelationship::class, 'family_person_id');
    }

    /** @return HasMany<FamilyRelationship, $this> */
    public function inverseRelationships(): HasMany
    {
        return $this->hasMany(FamilyRelationship::class, 'related_person_id');
    }

    /** @return HasMany<FamilyMedicalRecord, $this> */
    public function medicalRecords(): HasMany
    {
        return $this->hasMany(FamilyMedicalRecord::class);
    }
}
