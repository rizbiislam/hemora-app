<?php

namespace App\Policies;

use App\Models\AbuseReport;
use App\Models\User;

/**
 * Row-level security policy for safety and anti-bullying reports.
 */
class AbuseReportPolicy
{
    public function view(User $user, AbuseReport $report): bool
    {
        return $user->account_status === 'active'
            && ($user->role === 'admin' || $report->reporter_id === $user->id);
    }

    public function moderate(User $user): bool
    {
        return $user->account_status === 'active' && $user->role === 'admin';
    }
}
