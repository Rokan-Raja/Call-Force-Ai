<?php

namespace App\Policies;

use App\Enums\OrganizationStatus;
use App\Models\Campaign;
use App\Models\Organization;
use App\Models\User;

class CampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isClient();
    }

    public function view(User $user, Campaign $campaign): bool
    {
        return $user->isClient()
            && $campaign->organization?->owner_user_id === $user->getKey();
    }

    public function create(User $user): bool
    {
        $organization = $user->ownedOrganization()->first();

        return $user->isClient()
            && $organization instanceof Organization
            && ! $organization->trashed()
            && $organization->status === OrganizationStatus::Active;
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return $this->view($user, $campaign);
    }
}
