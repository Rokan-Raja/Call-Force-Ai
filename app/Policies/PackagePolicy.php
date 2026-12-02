<?php

namespace App\Policies;

use App\Models\Package;
use App\Models\User;

class PackagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Package $package): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->can('manage-packages');
    }

    public function update(User $user, Package $package): bool
    {
        return $user->can('manage-packages');
    }

    public function delete(User $user, Package $package): bool
    {
        return $user->can('manage-packages');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('manage-packages');
    }

    public function restore(User $user, Package $package): bool
    {
        return $user->can('manage-packages');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('manage-packages');
    }
}
