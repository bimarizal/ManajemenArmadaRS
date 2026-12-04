<?php

namespace App\Policies;

use App\Models\ProblemReport;
use App\Models\User;

class ProblemReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('problems.view') || $user->can('problems.create');
    }

    public function view(User $user, ProblemReport $report): bool
    {
        if ($user->can('problems.view')) {
            return true;
        }

        return $user->driver?->id === $report->driver_id;
    }

    public function create(User $user): bool
    {
        return $user->can('problems.create');
    }

    public function verify(User $user, ProblemReport $report): bool
    {
        return $user->can('problems.verify');
    }

    public function resolve(User $user, ProblemReport $report): bool
    {
        return $user->can('problems.verify') || $user->isKasubag();
    }
}
