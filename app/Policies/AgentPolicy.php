<?php

namespace App\Policies;

use App\Models\Agent;
use App\Models\User;

class AgentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-agents');
    }

    public function view(User $user, Agent $agent): bool
    {
        return $user->can('view-agents');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-agents');
    }

    public function update(User $user, Agent $agent): bool
    {
        return $user->can('manage-agents');
    }

    public function delete(User $user, Agent $agent): bool
    {
        return $user->can('manage-agents');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('manage-agents');
    }

    public function restore(User $user, Agent $agent): bool
    {
        return $user->can('manage-agents');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('manage-agents');
    }
}
