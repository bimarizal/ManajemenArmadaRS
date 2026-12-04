<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicle;

class VehiclePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('vehicles.view');
    }

    public function view(User $user, Vehicle $vehicle): bool
    {
        if ($user->can('vehicles.manage') || $user->isKasubag() || $user->isPjGarasi()) {
            return true;
        }

        if (! $user->isDriver() || ! $user->driver) {
            return false;
        }

        // Driver hanya bisa melihat unit default-nya atau unit yang sedang/pernah ditugaskan padanya
        return $user->driver->default_vehicle_id === $vehicle->id;
    }

    public function create(User $user): bool
    {
        return $user->can('vehicles.manage');
    }

    public function update(User $user, Vehicle $vehicle): bool
    {
        return $user->can('vehicles.manage');
    }

    public function delete(User $user, Vehicle $vehicle): bool
    {
        return $user->can('vehicles.manage');
    }
}
