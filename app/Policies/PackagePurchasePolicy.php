<?php

namespace App\Policies;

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
        return $user->can('view-finance');
    }

    public function create(User $user): bool
    {
        return false;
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
