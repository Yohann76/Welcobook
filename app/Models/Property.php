<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property-read User $user
 * @property string $name
 * @property string|null $city
 * @property-read WelcomeGuide|null $welcomeGuide
 */
#[Fillable(['name', 'city'])]
class Property extends Model
{
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasOne<WelcomeGuide, $this> */
    public function welcomeGuide(): HasOne
    {
        return $this->hasOne(WelcomeGuide::class);
    }
}
