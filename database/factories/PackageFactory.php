<?php

namespace Database\Factories;

use App\Enums\PackageStatus;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    protected $model = Package::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->optional()->sentence(),
            'price' => fake()->randomFloat(2, 5, 1000),
            'credits' => fake()->randomFloat(2, 5, 1000),
            'status' => PackageStatus::Active,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => PackageStatus::Active]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => PackageStatus::Inactive]);
    }
}
