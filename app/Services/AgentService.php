<?php

namespace App\Services;

use App\Enums\AgentStatus;
use App\Models\Agent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AgentService
{
    public function create(array $data): Agent
    {
        Gate::authorize('create', Agent::class);

        return DB::transaction(
            fn (): Agent => Agent::query()->create($this->normalizeTransferSettings($data)),
        );
    }

    public function update(Agent $agent, array $data): Agent
    {
        Gate::authorize('update', $agent);

        return DB::transaction(function () use ($agent, $data): Agent {
            $agent->update($this->normalizeTransferSettings($data));

            return $agent->refresh();
        });
    }

    /**
     * @param  iterable<Agent>  $agents
     */
    public function setStatus(iterable $agents, AgentStatus $status): void
    {
        Gate::authorize('manage-agents');

        $ids = collect($agents)->map(
            static fn (Agent $agent): int => $agent->getKey(),
        )->all();

        if ($ids === []) {
            return;
        }

        DB::transaction(function () use ($ids, $status): void {
            Agent::query()
                ->whereKey($ids)
                ->whereNull('deleted_at')
                ->update([
                    'status' => $status->value,
                    'updated_at' => now(),
                ]);
        });
    }

    /**
     * @param  iterable<Agent>  $agents
     */
    public function softDeleteMany(iterable $agents): void
    {
        Gate::authorize('manage-agents');

        DB::transaction(function () use ($agents): void {
            foreach ($agents as $agent) {
                if (! $agent->trashed()) {
                    $agent->delete();
                }
            }
        });
    }

    /**
     * @param  iterable<Agent>  $agents
     */
    public function restoreMany(iterable $agents): void
    {
        Gate::authorize('manage-agents');

        DB::transaction(function () use ($agents): void {
            foreach ($agents as $agent) {
                if ($agent->trashed()) {
                    $agent->restore();
                }
            }
        });
    }

    private function normalizeTransferSettings(array $data): array
    {
        if (! ($data['transfer_enabled'] ?? false)) {
            $data['transfer_number'] = null;
        }

        return $data;
    }
}
