<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-organizations');
    }

    public function view(User $user, Organization $organization): bool
    {
        return $user->can('view-organizations');
    }

    public function viewWallet(User $user, Organization $organization): bool
    {
        return $user->isClient() && $organization->owner_user_id === $user->getKey();
    }

    public function create(User $user): bool
    {
        return $user->can('manage-organizations');
    }

    public function update(User $user, Organization $organization): bool
    {
        return $user->can('manage-organizations');
    }

    public function delete(User $user, Organization $organization): bool
    {
        return $user->can('manage-organizations');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('manage-organizations');
    }

    public function restore(User $user, Organization $organization): bool
    {
        return $user->can('manage-organizations');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('manage-organizations');
    }
}
