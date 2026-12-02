<?php

namespace App\Services;

use App\Models\ClientProfile;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OnboardingService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function complete(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            ClientProfile::updateOrCreate(
                ['user_id' => $user->getKey()],
                [
                    'phone' => $data['contact_phone'],
                    'country' => $data['country'],
                    'timezone' => $data['timezone'],
                    'company_size' => $data['company_size'],
                    'use_case' => $data['use_case'],
                ],
            );

            $organization = Organization::withTrashed()
                ->where('owner_user_id', $user->getKey())
                ->first();

            if ($organization === null) {
                $organization = Organization::create([
                    'name' => $data['organization_name'],
                    'owner_user_id' => $user->getKey(),
                    'contact_name' => $user->name,
                    'contact_email' => $user->email,
                    'contact_phone' => $data['contact_phone'],
                    'status' => 'active',
                ]);

                $organization->wallet()->create(['balance' => '0.00']);
            } else {
                $organization->restore();
                $organization->update([
                    'name' => $data['organization_name'],
                    'contact_name' => $user->name,
                    'contact_email' => $user->email,
                    'contact_phone' => $data['contact_phone'],
                    'status' => 'active',
                ]);
            }

            $user->forceFill(['onboarding_completed_at' => now()])->save();

            $this->audit->log('onboarding.completed', 'Client completed onboarding.', $organization, user: $user);

            return $user->refresh();
        });
    }
}
