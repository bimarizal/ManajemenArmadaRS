<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VehicleUsage;

class VehicleUsagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('usages.view_all') || $user->can('usages.use');
    }

    public function view(User $user, VehicleUsage $usage): bool
    {
        if ($user->can('usages.view_all')) {
            return true;
        }

        return $user->driver?->id === $usage->driver_id;
    }

    public function create(User $user): bool
    {
        return $user->can('usages.use') || $user->can('usages.manage');
    }

    public function end(User $user, VehicleUsage $usage): bool
    {
        if ($user->can('usages.manage')) {
            return true;
        }

        return $user->driver?->id === $usage->driver_id;
    }
}
