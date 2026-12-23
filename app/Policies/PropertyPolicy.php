<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PropertyPolicy
{
    /** Keep another host's property indistinguishable from a missing property. */
    public function manage(User $user, Property $property): Response
    {
        return $user->id === $property->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
