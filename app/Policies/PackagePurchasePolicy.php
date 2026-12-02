<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\PackagePurchase;
use App\Models\User;

class PackagePurchasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-finance');
    }

    public function view(User $user, PackagePurchase $packagePurchase): bool
    {
        return $user->can('view-finance')
            || ($user->isClient() && $packagePurchase->organization->owner_user_id === $user->getKey());
    }

    public function create(User $user, Organization $organization): bool
    {
        return $user->isClient()
            && $organization->owner_user_id === $user->getKey()
            && ! $organization->trashed()
            && $organization->status->value === 'active';
    }

    public function update(User $user, PackagePurchase $packagePurchase): bool
    {
        return false;
    }

    public function delete(User $user, PackagePurchase $packagePurchase): bool
    {
        return false;
    }
}
