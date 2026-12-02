<?php

namespace App\Jobs;

use App\Enums\CampaignContactStatus;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Services\AuditLogService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class DispatchCampaignContacts implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly int $campaignId,
    ) {}

    public function handle(AuditLogService $audit): void
    {
        $shouldDispatch = DB::transaction(function (): bool {
            $campaign = Campaign::query()->lockForUpdate()->find($this->campaignId);

            if (! $campaign) {
                return false;
            }

            if ($campaign->status === CampaignStatus::Queued) {
                $campaign->update([
                    'status' => CampaignStatus::Running,
                    'started_at' => $campaign->started_at ?? now(),
                ]);
            } elseif ($campaign->status === CampaignStatus::Running && $campaign->started_at === null) {
                $campaign->update(['started_at' => now()]);
            }

            return $campaign->status === CampaignStatus::Running;
        });

        if (! $shouldDispatch) {
            return;
        }

        CampaignContact::query()
            ->where('campaign_id', $this->campaignId)
            ->where('status', CampaignContactStatus::Pending->value)
            ->orderBy('id')
            ->chunkById(100, function ($contacts): void {
                foreach ($contacts as $contact) {
                    DialCampaignContact::dispatch($contact->getKey());
                }
            });

        $audit->log(
            'job.campaign_dispatched',
            'Queued pending campaign contacts for dialing.',
            properties: ['campaign_id' => $this->campaignId],
            category: 'system',
            actorType: 'job',
        );
    }
}
