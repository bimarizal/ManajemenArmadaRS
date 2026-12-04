<?php

namespace App\Policies;

use App\Models\Driver;
use App\Models\User;

class DriverPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('drivers.view');
    }

    public function view(User $user, Driver $driver): bool
    {
        if ($user->can('drivers.view')) {
            return true;
        }

        return $user->driver?->id === $driver->id;
    }

    public function create(User $user): bool
    {
        return $user->can('drivers.manage');
    }

    public function update(User $user, Driver $driver): bool
    {
        return $user->can('drivers.manage');
    }

    public function delete(User $user, Driver $driver): bool
    {
        return $user->can('drivers.manage');
    }
}
