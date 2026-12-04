<?php

namespace App\Policies;

use App\Models\ServiceRecord;
use App\Models\User;

class ServiceRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('services.view');
    }

    public function view(User $user, ServiceRecord $record): bool
    {
        return $user->can('services.view');
    }

    public function create(User $user): bool
    {
        return $user->can('services.manage');
    }

    public function update(User $user, ServiceRecord $record): bool
    {
        return $user->can('services.manage');
    }

    public function delete(User $user, ServiceRecord $record): bool
    {
        return $user->isKasubag();
    }
}
