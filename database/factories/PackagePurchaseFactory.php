<?php

namespace Database\Factories;

use App\Enums\PackagePurchaseStatus;
use App\Models\Organization;
use App\Models\Package;
use App\Models\PackagePurchase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PackagePurchase>
 */
class PackagePurchaseFactory extends Factory
{
    protected $model = PackagePurchase::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'package_id' => Package::factory(),
            'amount' => fake()->randomFloat(2, 5, 1000),
            'credits' => fake()->randomFloat(2, 5, 1000),
            'status' => PackagePurchaseStatus::Completed,
            'gateway' => 'stripe',
            'gateway_reference' => fake()->uuid(),
            'purchased_at' => now(),
        ];
    }

    public function forPackage(Package $package): static
    {
        return $this->for($package)->state([
            'amount' => $package->price,
            'credits' => $package->credits,
        ]);
    }

    public function pending(): static
    {
        return $this->state([
            'status' => PackagePurchaseStatus::Pending,
            'purchased_at' => null,
        ]);
    }
}
