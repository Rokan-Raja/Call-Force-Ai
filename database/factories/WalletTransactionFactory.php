<?php

namespace Database\Factories;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WalletTransaction>
 */
class WalletTransactionFactory extends Factory
{
    protected $model = WalletTransaction::class;

    public function definition(): array
    {
        return [
            'wallet_id' => Wallet::factory(),
            'type' => fake()->randomElement(['credit', 'debit']),
            'amount' => fake()->randomFloat(2, 1, 1000),
            'balance_after' => fake()->randomFloat(2, 1, 1000),
            'description' => fake()->optional()->sentence(),
            'reference' => fake()->optional()->uuid(),
            'created_at' => now(),
        ];
    }
}
