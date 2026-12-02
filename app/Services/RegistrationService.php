<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $user->forceFill(['role' => UserRole::Client])->save();

            $this->audit->log('user.registered', 'Client account registered.', $user, user: $user);

            return $user;
        });
    }
}
