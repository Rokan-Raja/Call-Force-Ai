<?php

namespace Database\Factories;

use App\Enums\OrganizationStatus;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'status' => fake()->randomElement(OrganizationStatus::cases()),
            'contact_name' => fake()->name(),
            'contact_email' => fake()->safeEmail(),
            'contact_phone' => fake()->phoneNumber(),
            'sms_enabled' => fake()->boolean(),
            'call_transfer_enabled' => fake()->boolean(),
            'caller_memory_enabled' => fake()->boolean(),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => OrganizationStatus::Active]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => OrganizationStatus::Inactive]);
    }
}
