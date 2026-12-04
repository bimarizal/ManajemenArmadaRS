<?php

namespace App\Policies;

use App\Models\FuelLog;
use App\Models\User;

class FuelLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('fuel.view') || $user->can('fuel.create');
    }

    public function view(User $user, FuelLog $fuelLog): bool
    {
        if ($user->can('fuel.view')) {
            return true;
        }

        return $user->driver?->id === $fuelLog->driver_id;
    }

    public function create(User $user): bool
    {
        return $user->can('fuel.create');
    }

    public function update(User $user, FuelLog $fuelLog): bool
    {
        if ($user->can('fuel.verify') || $user->can('fuel.correct')) {
            return true;
        }

        return $user->driver?->id === $fuelLog->driver_id && $fuelLog->isEditableBy($user);
    }

    public function delete(User $user, FuelLog $fuelLog): bool
    {
        return $user->isKasubag();
    }

    public function verify(User $user, FuelLog $fuelLog): bool
    {
        return $user->can('fuel.verify');
    }

    public function correct(User $user, FuelLog $fuelLog): bool
    {
        return $user->can('fuel.correct');
    }
}
