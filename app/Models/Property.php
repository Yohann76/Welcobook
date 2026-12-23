<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string|null $city
 * @property-read WelcomeGuide|null $welcomeGuide
 */
#[Fillable(['name', 'city'])]
class Property extends Model
{
    /** @return HasOne<WelcomeGuide, $this> */
    public function welcomeGuide(): HasOne
    {
        return $this->hasOne(WelcomeGuide::class);
    }
}
