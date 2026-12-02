<?php

namespace App\Http\Controllers;

use App\Enums\AgentDirection;
use App\Enums\AgentStatus;
use App\Models\Agent;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentApiController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $organization = $request->authUser()?->ownedOrganization()->first();

        if ($organization === null) {
            return ApiResponse::success([], 'Agents loaded.');
        }

        $agents = Agent::query()
            ->where('organization_id', $organization->getKey())
            ->where('status', AgentStatus::Active->value)
            ->where('direction', AgentDirection::Outbound->value)
            ->orderBy('name')
            ->get(['id', 'name']);

        return ApiResponse::success($agents, 'Agents loaded.');
    }
}
