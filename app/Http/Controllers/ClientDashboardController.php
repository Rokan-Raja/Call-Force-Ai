<?php

namespace App\Http\Controllers;

use App\Enums\AgentStatus;
use App\Enums\CampaignContactStatus;
use App\Enums\CampaignStatus;
use App\Enums\OrganizationStatus;
use App\Models\Agent;
use App\Models\CallTransaction;
use App\Models\Campaign;
use App\Models\Organization;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientDashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $organization = $request->authUser()?->ownedOrganization()->first();

        if (! $organization instanceof Organization) {
            return ApiResponse::success([
                'organization' => null,
                'wallet_balance' => '0.00',
                'active_agents' => 0,
                'active_campaigns' => 0,
                'calls_this_month' => 0,
                'revenue_this_month' => '0.00',
                'cost_this_month' => '0.00',
                'profit_this_month' => '0.00',
                'recent_campaigns' => [],
            ], 'Dashboard loaded.');
        }

        $organizationId = $organization->getKey();
        $monthStart = now()->startOfMonth();

        $financials = CallTransaction::query()
            ->where('organization_id', $organizationId)
            ->where('occurred_at', '>=', $monthStart)
            ->selectRaw('COALESCE(SUM(revenue), 0) AS revenue, COALESCE(SUM(cost), 0) AS cost, COALESCE(SUM(profit), 0) AS profit')
            ->first();

        $recentCampaigns = Campaign::query()
            ->where('organization_id', $organizationId)
            ->withCount('contacts')
            ->withCount([
                'contacts as finished_contacts_count' => fn (Builder $query): Builder => $query
                    ->whereIn('status', array_map(
                        static fn (CampaignContactStatus $status): string => $status->value,
                        CampaignContactStatus::terminal(),
                    )),
            ])
            ->latest()
            ->limit(5)
            ->get(['id', 'name', 'status', 'outbound_number', 'created_at'])
            ->map(fn (Campaign $campaign): array => [
                'id' => $campaign->getKey(),
                'name' => $campaign->name,
                'status' => $campaign->status->value,
                'outbound_number' => $campaign->outbound_number,
                'contacts_count' => $campaign->contacts_count,
                'finished_contacts_count' => $campaign->finished_contacts_count,
                'created_at' => $campaign->created_at,
            ])
            ->all();

        return ApiResponse::success([
            'organization' => [
                'name' => $organization->name,
                'status' => $organization->status === OrganizationStatus::Active ? 'active' : 'inactive',
            ],
            'wallet_balance' => $organization->wallet?->balance ?? '0.00',
            'active_agents' => Agent::where('organization_id', $organizationId)
                ->where('status', AgentStatus::Active->value)
                ->count(),
            'active_campaigns' => Campaign::where('organization_id', $organizationId)
                ->whereIn('status', [CampaignStatus::Queued->value, CampaignStatus::Running->value, CampaignStatus::Paused->value])
                ->count(),
            'calls_this_month' => CallTransaction::where('organization_id', $organizationId)
                ->where('occurred_at', '>=', $monthStart)
                ->count(),
            'revenue_this_month' => (string) ($financials?->revenue ?? 0),
            'cost_this_month' => (string) ($financials?->cost ?? 0),
            'profit_this_month' => (string) ($financials?->profit ?? 0),
            'recent_campaigns' => $recentCampaigns,
        ], 'Dashboard loaded.');
    }
}
