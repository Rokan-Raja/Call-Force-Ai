<?php

namespace App\Services;

use App\Enums\AgentStatus;
use App\Models\Agent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AgentService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function create(array $data): Agent
    {
        Gate::authorize('create', Agent::class);

        return DB::transaction(function () use ($data): Agent {
            $agent = Agent::query()->create($this->normalizeTransferSettings($data));

            $this->audit->log('agent.created', "Agent '{$agent->name}' created.", $agent);

            return $agent;
        });
    }

    public function update(Agent $agent, array $data): Agent
    {
        Gate::authorize('update', $agent);

        return DB::transaction(function () use ($agent, $data): Agent {
            $agent->update($this->normalizeTransferSettings($data));

            $this->audit->log('agent.updated', "Agent '{$agent->name}' updated.", $agent);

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

        $this->audit->log('agent.status_changed', 'Agent status changed.', properties: [
            'agent_ids' => $ids,
            'status' => $status->value,
        ]);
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

        $this->audit->log('agent.deleted', 'Agents soft deleted.', properties: [
            'agent_ids' => collect($agents)->map(fn (Agent $agent): int => $agent->getKey())->all(),
        ]);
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

        $this->audit->log('agent.restored', 'Agents restored.', properties: [
            'agent_ids' => collect($agents)->map(fn (Agent $agent): int => $agent->getKey())->all(),
        ]);
    }

    private function normalizeTransferSettings(array $data): array
    {
        if (! ($data['transfer_enabled'] ?? false)) {
            $data['transfer_number'] = null;
        }

        return $data;
    }
}
