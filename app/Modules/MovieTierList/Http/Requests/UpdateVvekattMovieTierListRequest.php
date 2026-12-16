<?php

declare(strict_types=1);

namespace App\Modules\MovieTierList\Http\Requests;

class UpdateVvekattMovieTierListRequest extends UpdateMovieTierListRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['movies'] = ['present', 'array', 'max:500'];

        return $rules;
    }
}
