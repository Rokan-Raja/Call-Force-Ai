<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(DemoDataSeeder::class);

        foreach ([
            'Super Admin' => ['email' => 'superadmin@example.com', 'role' => UserRole::SuperAdmin],
            'Finance' => ['email' => 'finance@example.com', 'role' => UserRole::Finance],
            'Support' => ['email' => 'support@example.com', 'role' => UserRole::Support],
        ] as $name => $account) {
            $user = User::firstOrNew(['email' => $account['email']]);
            $user->forceFill([
                'name' => $name,
                'password' => 'password',
                'role' => $account['role'],
            ])
                ->save();
        }
    }
}
