<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AdminUserService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function create(array $data): User
    {
        Gate::authorize('manage-staff');

        $role = $data['role'];
        unset($data['role'], $data['password_confirmation']);

        $user = User::query()->create($data);
        $user->forceFill(['role' => $role])->save();

        $this->audit->log('admin_user.created', "Admin user '{$user->name}' created.", $user, properties: [
            'role' => $role instanceof UserRole ? $role->value : $role,
        ]);

        return $user->refresh();
    }

    public function update(User $user, array $data): User
    {
        Gate::authorize('manage-staff');

        $role = $data['role'] ?? null;
        unset($data['role'], $data['password_confirmation']);

        $previousRole = $user->role;

        if ($user->id === auth()->id() && $role !== null && $role !== UserRole::SuperAdmin) {
            $role = null;
        }

        $user->update($data);

        if ($role !== null) {
            $user->forceFill(['role' => $role])->save();
        }

        $roleChanged = $role !== null && $role !== $previousRole;

        $this->audit->log(
            'admin_user.updated',
            "Admin user '{$user->name}' updated.",
            $user,
            properties: $roleChanged ? ['role_changed' => true] : [],
            category: 'auth',
            oldValues: $roleChanged ? ['role' => $previousRole->value] : null,
            newValues: $roleChanged ? ['role' => $role->value] : null,
        );

        return $user->refresh();
    }

    public function delete(User $user): void
    {
        Gate::authorize('manage-staff');

        if ($user->id === auth()->id()) {
            abort(422, 'You cannot delete your own account.');
        }

        $user->delete();

        $this->audit->log('admin_user.deleted', "Admin user '{$user->name}' deleted.", $user);
    }
}
