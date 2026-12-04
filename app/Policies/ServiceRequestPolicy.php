<?php

namespace App\Policies;

use App\Models\ServiceRequest;
use App\Models\User;

class ServiceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('services.view');
    }

    public function view(User $user, ServiceRequest $request): bool
    {
        return $user->can('services.view');
    }

    public function create(User $user): bool
    {
        return $user->can('services.request');
    }

    public function update(User $user, ServiceRequest $request): bool
    {
        // Hanya pengajuan yang masih menunggu/revisi yang dapat diubah, oleh PJ Garasi.
        return $user->can('services.request')
            && in_array($request->status, [ServiceRequest::STATUS_DIAJUKAN, ServiceRequest::STATUS_REVISI], true);
    }

    public function approve(User $user, ServiceRequest $request): bool
    {
        return $user->can('services.approve') && $request->isPending();
    }

    public function reject(User $user, ServiceRequest $request): bool
    {
        return $user->can('services.approve') && $request->isPending();
    }

    public function complete(User $user, ServiceRequest $request): bool
    {
        return $user->can('services.manage') && $request->isApproved();
    }
}
