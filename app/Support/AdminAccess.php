<?php

namespace App\Support;

use App\Models\User;

class AdminAccess
{
    public const ABILITY = 'access-admin';

    /** The address must be verified: typing it at registration proves nothing. */
    public static function allows(User $user): bool
    {
        $adminEmail = config('admin.email');

        return is_string($adminEmail)
            && $adminEmail !== ''
            && $user->hasVerifiedEmail()
            && strcasecmp($user->email, $adminEmail) === 0;
    }
}
