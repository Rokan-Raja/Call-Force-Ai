<?php

namespace Database\Factories;

use App\Enums\AgentCallType;
use App\Enums\AgentDirection;
use App\Enums\AgentStatus;
use App\Models\Agent;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Agent>
 */
class AgentFactory extends Factory
{
    protected $model = Agent::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->name(),
            'phone_number' => fake()->unique()->numerify('+1##########'),
            'voice' => fake()->randomElement(['voice-default', 'voice-'.fake()->unique()->numberBetween(1, 1000)]),
            'languages' => ['en-US'],
            'status' => fake()->randomElement(AgentStatus::cases()),
            'direction' => fake()->randomElement(AgentDirection::cases()),
            'call_type' => fake()->randomElement(AgentCallType::cases()),
            'transfer_enabled' => false,
            'transfer_number' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => AgentStatus::Active]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => AgentStatus::Inactive]);
    }

    public function inbound(): static
    {
        return $this->state(fn (): array => ['direction' => AgentDirection::Inbound]);
    }

    public function outbound(): static
    {
        return $this->state(fn (): array => ['direction' => AgentDirection::Outbound]);
    }

    public function sip(): static
    {
        return $this->state(fn (): array => ['call_type' => AgentCallType::Sip]);
    }

    public function web(): static
    {
        return $this->state(fn (): array => ['call_type' => AgentCallType::Web]);
    }
}
