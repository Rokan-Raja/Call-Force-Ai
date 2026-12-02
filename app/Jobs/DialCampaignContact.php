<?php

namespace App\Jobs;

use App\Enums\CampaignContactStatus;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Services\AuditLogService;
use App\Services\CampaignDialOutcome;
use App\Services\FakeCampaignDialer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class DialCampaignContact implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 100;

    public readonly string $attemptToken;

    public function __construct(
        public readonly int $contactId,
    ) {
        $this->attemptToken = (string) Str::uuid();
    }

    public function handle(FakeCampaignDialer $dialer): void
    {
        $contact = CampaignContact::query()->with('campaign')->find($this->contactId);

        if (! $contact) {
            return;
        }

        $ownsActiveAttempt = $contact->dial_token === $this->attemptToken
            && in_array($contact->status, [CampaignContactStatus::Dialing, CampaignContactStatus::InProgress], true);

        if (! $ownsActiveAttempt && $contact->campaign->status !== CampaignStatus::Running) {
            return;
        }

        $lock = $this->acquireOrganizationSlot($contact->organization_id);

        if (! $lock) {
            $this->release(2);

            return;
        }

        try {
            $claimedStatus = $this->claimContact();

            if ($claimedStatus === null) {
                return;
            }

            $outcome = $claimedStatus === CampaignContactStatus::InProgress
                ? new CampaignDialOutcome(CampaignContactStatus::Ended, $contact->fresh()->duration_seconds)
                : $dialer->dial($contact->fresh());

            if ($outcome->status === CampaignContactStatus::Ended && ! $this->markInProgress($outcome)) {
                return;
            }

            if ($outcome->status === CampaignContactStatus::Ended) {
                usleep(max(0, (int) config('campaigns.answer_visibility_delay_milliseconds')) * 1000);
            }

            $this->finishContact($outcome);
        } catch (Throwable $exception) {
            $this->failContactAfterException();

            throw $exception;
        } finally {
            $lock->release();
        }
    }

    public function failed(?Throwable $exception): void
    {
        DB::transaction(function (): void {
            $contact = CampaignContact::query()->find($this->contactId);

            if (! $contact || in_array($contact->status, CampaignContactStatus::terminal(), true)) {
                return;
            }

            $campaign = Campaign::query()->lockForUpdate()->find($contact->campaign_id);
            $contact = CampaignContact::query()->lockForUpdate()->find($this->contactId);

            if (
                ! $contact
                || in_array($contact->status, CampaignContactStatus::terminal(), true)
                || ($contact->dial_token !== null && $contact->dial_token !== $this->attemptToken)
            ) {
                return;
            }

            $wasStopped = $campaign?->status === CampaignStatus::Stopped;
            $contact->update([
                'status' => $wasStopped ? CampaignContactStatus::Cancelled : CampaignContactStatus::Failed,
                'failure_reason' => $wasStopped ? null : 'The queued dial attempt could not be completed.',
                'dial_token' => null,
                'ended_at' => now(),
            ]);

            $this->completeCampaignWhenFinished($campaign);

            app(AuditLogService::class)->log(
                'job.dial_failed',
                'A queued dial attempt failed.',
                $contact,
                properties: ['contact_id' => $this->contactId],
                category: 'system',
                actorType: 'job',
            );
        });
    }

    private function acquireOrganizationSlot(int $organizationId): ?Lock
    {
        $slotCount = max(1, (int) config('campaigns.max_concurrent_per_organization'));
        $lockSeconds = max(10, (int) config('campaigns.organization_lock_seconds'));

        for ($slot = 1; $slot <= $slotCount; $slot++) {
            $lock = Cache::lock("campaigns:organization:{$organizationId}:slot:{$slot}", $lockSeconds);

            if ($lock->get()) {
                return $lock;
            }
        }

        return null;
    }

    private function claimContact(): ?CampaignContactStatus
    {
        return DB::transaction(function (): ?CampaignContactStatus {
            $contact = CampaignContact::query()->find($this->contactId);

            if (! $contact) {
                return null;
            }

            $campaign = Campaign::query()->lockForUpdate()->find($contact->campaign_id);

            $contact = CampaignContact::query()->lockForUpdate()->find($this->contactId);

            if (! $campaign || ! $contact) {
                return null;
            }

            $ownsAttempt = $contact->dial_token === $this->attemptToken;

            if ($campaign->status === CampaignStatus::Stopped) {
                if ($ownsAttempt && in_array($contact->status, [CampaignContactStatus::Dialing, CampaignContactStatus::InProgress], true)) {
                    $contact->update([
                        'status' => CampaignContactStatus::Cancelled,
                        'dial_token' => null,
                        'ended_at' => now(),
                    ]);
                }

                return null;
            }

            if ($contact->status === CampaignContactStatus::Pending && $campaign->status === CampaignStatus::Running) {
                $contact->update([
                    'status' => CampaignContactStatus::Dialing,
                    'attempts' => $contact->attempts + 1,
                    'dial_token' => $this->attemptToken,
                    'started_at' => now(),
                ]);

                return CampaignContactStatus::Dialing;
            }

            if (
                $ownsAttempt
                && in_array($campaign->status, [CampaignStatus::Running, CampaignStatus::Paused], true)
                && in_array($contact->status, [CampaignContactStatus::Dialing, CampaignContactStatus::InProgress], true)
            ) {
                return $contact->status;
            }

            return null;
        });
    }

    private function markInProgress(CampaignDialOutcome $outcome): bool
    {
        return DB::transaction(function () use ($outcome): bool {
            $contact = CampaignContact::query()->find($this->contactId);
            $campaign = $contact ? Campaign::query()->lockForUpdate()->find($contact->campaign_id) : null;
            $contact = $contact ? CampaignContact::query()->lockForUpdate()->find($this->contactId) : null;

            if (
                ! $contact
                || ! $campaign
                || $contact->dial_token !== $this->attemptToken
                || $campaign->status === CampaignStatus::Stopped
            ) {
                if ($contact && $campaign?->status === CampaignStatus::Stopped) {
                    $contact->update([
                        'status' => CampaignContactStatus::Cancelled,
                        'dial_token' => null,
                        'duration_seconds' => $outcome->durationSeconds,
                        'ended_at' => now(),
                    ]);
                }

                return false;
            }

            $contact->update([
                'status' => CampaignContactStatus::InProgress,
                'duration_seconds' => $outcome->durationSeconds,
            ]);

            return true;
        });
    }

    private function finishContact(CampaignDialOutcome $outcome): void
    {
        DB::transaction(function () use ($outcome): void {
            $contact = CampaignContact::query()->find($this->contactId);

            if (! $contact) {
                return;
            }

            $campaign = Campaign::query()->lockForUpdate()->find($contact->campaign_id);
            $contact = CampaignContact::query()->lockForUpdate()->find($this->contactId);

            if (! $campaign || ! $contact || $contact->dial_token !== $this->attemptToken) {
                return;
            }

            $stopped = $campaign->status === CampaignStatus::Stopped;
            $contact->update([
                'status' => $stopped ? CampaignContactStatus::Cancelled : $outcome->status,
                'duration_seconds' => $outcome->durationSeconds,
                'failure_reason' => $stopped ? null : $outcome->failureReason,
                'dial_token' => null,
                'ended_at' => now(),
            ]);

            $this->completeCampaignWhenFinished($campaign);
        });
    }

    private function completeCampaignWhenFinished(?Campaign $campaign): void
    {
        if (! $campaign || ! in_array($campaign->status, [CampaignStatus::Running, CampaignStatus::Paused], true)) {
            return;
        }

        $hasUnfinishedContacts = $campaign->contacts()
            ->whereNotIn('status', array_map(
                static fn (CampaignContactStatus $status): string => $status->value,
                CampaignContactStatus::terminal(),
            ))
            ->exists();

        if (! $hasUnfinishedContacts) {
            $campaign->update([
                'status' => CampaignStatus::Completed,
                'completed_at' => now(),
            ]);
        }
    }

    private function failContactAfterException(): void
    {
        DB::transaction(function (): void {
            $contact = CampaignContact::query()->find($this->contactId);

            if (! $contact) {
                return;
            }

            $campaign = Campaign::query()->lockForUpdate()->find($contact->campaign_id);
            $contact = CampaignContact::query()->lockForUpdate()->find($this->contactId);

            if (
                ! $contact
                || ! in_array($contact->status, [CampaignContactStatus::Dialing, CampaignContactStatus::InProgress], true)
                || $contact->dial_token !== $this->attemptToken
            ) {
                return;
            }

            $stopped = $campaign?->status === CampaignStatus::Stopped;
            $contact->update([
                'status' => $stopped ? CampaignContactStatus::Cancelled : CampaignContactStatus::Failed,
                'failure_reason' => $stopped ? null : 'The simulated dial attempt failed unexpectedly.',
                'dial_token' => null,
                'ended_at' => now(),
            ]);

            $this->completeCampaignWhenFinished($campaign);
        });
    }
}
