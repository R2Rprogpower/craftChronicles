<?php

declare(strict_types=1);

namespace App\Modules\MovieTierList\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $login_hash
 * @property string $password_hash
 * @property string $token_hash
 * @property int $singleton_key
 */
class VvekattMovieEditor extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'singleton_key',
        'login_hash',
        'password_hash',
        'token_hash',
    ];
}
