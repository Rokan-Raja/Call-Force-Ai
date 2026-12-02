<?php

namespace App\Http\Controllers\Campaigns;

use App\Http\Controllers\Controller;
use App\Http\Requests\Campaigns\CreateCampaignRequest;
use App\Http\Requests\Campaigns\PreviewCampaignContactsRequest;
use App\Models\Campaign;
use App\Services\CampaignService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampaignController extends Controller
{
    public function index(Request $request, CampaignService $campaigns): JsonResponse
    {
        $results = $campaigns->campaignsFor($request->authUser())
            ->paginate(20)
            ->through(static fn (Campaign $campaign): array => self::summary($campaign));

        return ApiResponse::success($results, 'Campaigns loaded.');
    }

    public function preview(
        PreviewCampaignContactsRequest $request,
        CampaignService $campaigns,
    ): JsonResponse {
        $preview = $campaigns->previewContacts(
            $request->authUser(),
            $request->file('contacts_file'),
        );

        return ApiResponse::success($preview, 'Contact list preview generated.');
    }

    public function store(CreateCampaignRequest $request, CampaignService $campaigns): JsonResponse
    {
        $campaign = $campaigns->create(
            $request->authUser(),
            $request->validated(),
            $request->file('contacts_file'),
        );

        return ApiResponse::success(self::summary($campaign), 'Campaign queued.', 201);
    }

    public function show(Request $request, Campaign $campaign, CampaignService $campaigns): JsonResponse
    {
        Gate::authorize('view', $campaign);

        return ApiResponse::success(
            $campaigns->snapshot(
                $campaign->loadMissing('agent:id,name'),
                max(1, $request->integer('contacts_page', 1)),
            ),
            'Campaign loaded.',
        );
    }

    public function pause(Campaign $campaign, CampaignService $campaigns): JsonResponse
    {
        $campaign = $campaigns->pause($campaign);

        return ApiResponse::success($campaigns->snapshot($campaign), 'Campaign paused.');
    }

    public function resume(Campaign $campaign, CampaignService $campaigns): JsonResponse
    {
        $campaign = $campaigns->resume($campaign);

        return ApiResponse::success($campaigns->snapshot($campaign), 'Campaign resumed.');
    }

    public function stop(Campaign $campaign, CampaignService $campaigns): JsonResponse
    {
        $campaign = $campaigns->stop($campaign);

        return ApiResponse::success($campaigns->snapshot($campaign), 'Campaign stopped.');
    }

    public function report(Campaign $campaign, CampaignService $campaigns): StreamedResponse
    {
        return $campaigns->exportReport($campaign);
    }

    /**
     * @return array<string, mixed>
     */
    private static function summary(Campaign $campaign): array
    {
        return [
            'id' => $campaign->getKey(),
            'name' => $campaign->name,
            'status' => $campaign->status->value,
            'outbound_number' => $campaign->outbound_number,
            'agent' => [
                'id' => $campaign->agent->getKey(),
                'name' => $campaign->agent->name,
            ],
            'contacts_count' => $campaign->contacts_count,
            'finished_contacts_count' => $campaign->finished_contacts_count,
            'created_at' => $campaign->created_at,
        ];
    }
}
