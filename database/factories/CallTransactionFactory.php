<?php

namespace Database\Factories;

use App\Models\Agent;
use App\Models\CallTransaction;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CallTransaction>
 */
class CallTransactionFactory extends Factory
{
    protected $model = CallTransaction::class;

    public function definition(): array
    {
        return [
            'agent_id' => Agent::factory(),
            'cost' => fake()->randomFloat(2, 0.01, 20),
            'revenue' => fake()->randomFloat(2, 0.01, 30),
            'occurred_at' => now(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (CallTransaction $transaction): void {
            $transaction->organization_id = $transaction->agent->organization_id;
        });
    }
}
