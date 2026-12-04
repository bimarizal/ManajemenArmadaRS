<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VehicleDocument;

class VehicleDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('documents.view');
    }

    public function view(User $user, VehicleDocument $document): bool
    {
        return $user->can('documents.view');
    }

    public function create(User $user): bool
    {
        return $user->can('documents.manage');
    }

    public function update(User $user, VehicleDocument $document): bool
    {
        return $user->can('documents.manage');
    }

    public function delete(User $user, VehicleDocument $document): bool
    {
        return $user->can('documents.manage');
    }
}
