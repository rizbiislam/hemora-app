<?php

namespace App\Policies;

use App\Models\User;

/**
 * Admin-only policy for inserting, updating, importing, and exporting users.
 */
class UserPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->account_status === 'active' && $actor->role === 'admin';
    }
}
