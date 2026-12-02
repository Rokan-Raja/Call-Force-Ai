<?php

namespace App\Http\Controllers\Campaigns;

use App\Enums\AgentDirection;
use App\Enums\AgentStatus;
use App\Enums\OrganizationStatus;
use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Campaign;
use App\Services\CampaignService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CampaignPageController extends Controller
{
    public function index(Request $request, CampaignService $campaigns): Response
    {
        Gate::authorize('viewAny', Campaign::class);

        $organization = $request->authUser()?->ownedOrganization()->first();
        $results = $campaigns->campaignsFor($request->authUser())
            ->paginate(15)
            ->through(static fn (Campaign $campaign): array => [
                'id' => $campaign->getKey(),
                'name' => $campaign->name,
                'status' => $campaign->status->value,
                'outbound_number' => $campaign->outbound_number,
                'agent_name' => $campaign->agent->name,
                'contacts_count' => $campaign->contacts_count,
                'finished_contacts_count' => $campaign->finished_contacts_count,
                'created_at' => $campaign->created_at,
            ]);

        return Inertia::render('pages/campaigns/CampaignIndexPage', [
            'organizationName' => $organization?->name,
            'campaigns' => $results,
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Campaign::class);

        $organization = $request->authUser()?->ownedOrganization()->first();

        if (
            ! $organization
            || $organization->trashed()
            || $organization->status !== OrganizationStatus::Active
        ) {
            abort(403);
        }

        $agents = Agent::query()
            ->where('organization_id', $organization->getKey())
            ->where('status', AgentStatus::Active->value)
            ->where('direction', AgentDirection::Outbound->value)
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('pages/campaigns/CampaignCreatePage', [
            'agents' => $agents,
        ]);
    }

    public function show(Campaign $campaign, CampaignService $campaigns): Response
    {
        Gate::authorize('view', $campaign);

        return Inertia::render('pages/campaigns/CampaignDetailPage', [
            ...$campaigns->snapshot($campaign->loadMissing('agent:id,name')),
        ]);
    }
}
