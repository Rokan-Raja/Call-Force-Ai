<?php

namespace App\Services;

use App\Enums\AgentDirection;
use App\Enums\AgentStatus;
use App\Enums\CampaignContactStatus;
use App\Enums\CampaignStatus;
use App\Enums\OrganizationStatus;
use App\Jobs\DispatchCampaignContacts;
use App\Models\Agent;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampaignService
{
    public function __construct(
        private readonly CampaignContactParser $contactParser,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @return array{
     *     contacts: list<array{phone: string, name: ?string, context: ?string, custom_data: array<string, ?string>}>,
     *     duplicates_removed: int,
     *     conflicting_phones: list<string>
     * }
     */
    public function previewContacts(User $user, UploadedFile $file): array
    {
        Gate::authorize('create', Campaign::class);
        $organization = $this->activeOrganizationFor($user);
        $import = $this->contactParser->parse($file);
        $conflicts = $this->conflictingPhones($organization, array_column($import['contacts'], 'phone'));

        return [
            ...$import,
            'conflicting_phones' => $conflicts,
        ];
    }

    public function create(User $user, array $data, UploadedFile $file): Campaign
    {
        Gate::authorize('create', Campaign::class);
        $organization = $this->activeOrganizationFor($user);
        $import = $this->contactParser->parse($file);

        $campaign = DB::transaction(function () use ($user, $organization, $data, $import): Campaign {
            $lockedOrganization = Organization::query()
                ->whereKey($organization->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrganization->owner_user_id !== $user->getKey()
                || $lockedOrganization->status !== OrganizationStatus::Active) {
                abort(403);
            }

            $agent = Agent::query()
                ->whereKey($data['agent_id'])
                ->where('organization_id', $lockedOrganization->getKey())
                ->where('status', AgentStatus::Active->value)
                ->where('direction', AgentDirection::Outbound->value)
                ->first();

            if (! $agent) {
                throw ValidationException::withMessages([
                    'agent_id' => 'Select an active outbound agent from your organization.',
                ]);
            }

            $alreadyRunning = Campaign::query()
                ->where('organization_id', $lockedOrganization->getKey())
                ->where('agent_id', $agent->getKey())
                ->whereIn('status', CampaignStatus::activeValues())
                ->lockForUpdate()
                ->exists();

            if ($alreadyRunning) {
                throw ValidationException::withMessages([
                    'agent_id' => 'This agent already has an active campaign.',
                ]);
            }

            $conflicts = $this->conflictingPhones(
                $lockedOrganization,
                array_column($import['contacts'], 'phone'),
            );

            if ($conflicts !== []) {
                $examples = implode(', ', array_slice($conflicts, 0, 5));

                throw ValidationException::withMessages([
                    'contacts_file' => "These numbers are already in an active campaign: {$examples}",
                ]);
            }

            $campaign = Campaign::query()->create([
                'organization_id' => $lockedOrganization->getKey(),
                'agent_id' => $agent->getKey(),
                'created_by' => $user->getKey(),
                'name' => $data['name'],
                'outbound_number' => $data['outbound_number'],
                'status' => CampaignStatus::Queued,
            ]);

            $now = now();
            $contacts = array_map(fn (array $contact): array => [
                'organization_id' => $lockedOrganization->getKey(),
                'campaign_id' => $campaign->getKey(),
                'phone' => $contact['phone'],
                'name' => $contact['name'],
                'context' => $contact['context'],
                'custom_data' => json_encode($contact['custom_data'], JSON_THROW_ON_ERROR),
                'status' => CampaignContactStatus::Pending->value,
                'attempts' => 0,
                'duration_seconds' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ], $import['contacts']);

            CampaignContact::query()->insert($contacts);

            return $campaign;
        });

        DispatchCampaignContacts::dispatch($campaign->getKey());

        $this->audit->log('campaign.created', "Campaign '{$campaign->name}' created.", $campaign, properties: [
            'campaign_id' => $campaign->getKey(),
            'agent_id' => $campaign->agent_id,
            'organization_id' => $campaign->organization_id,
        ]);

        return $campaign->fresh('agent:id,name')
            ->loadCount('contacts')
            ->loadCount([
                'contacts as finished_contacts_count' => fn (Builder $query): Builder => $query
                    ->whereIn('status', array_map(
                        static fn (CampaignContactStatus $status): string => $status->value,
                        CampaignContactStatus::terminal(),
                    )),
            ]);
    }

    public function campaignsFor(User $user): Builder
    {
        Gate::authorize('viewAny', Campaign::class);
        $organization = $user->ownedOrganization()->first();

        if (! $organization) {
            return Campaign::query()->whereRaw('1 = 0');
        }

        return Campaign::query()
            ->where('organization_id', $organization->getKey())
            ->with('agent:id,name')
            ->withCount('contacts')
            ->withCount([
                'contacts as finished_contacts_count' => fn (Builder $query): Builder => $query
                    ->whereIn('status', array_map(
                        static fn (CampaignContactStatus $status): string => $status->value,
                        CampaignContactStatus::terminal(),
                    )),
            ])
            ->latest('id');
    }

    /**
     * @return array{
     *     campaign: array<string, mixed>,
     *     progress: array{total: int, finished: int, percent: int, statuses: array<string, int>},
     *     contacts: LengthAwarePaginator
     * }
     */
    public function snapshot(Campaign $campaign, int $contactsPage = 1): array
    {
        $counts = $campaign->contacts()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $statuses = [];

        foreach (CampaignContactStatus::cases() as $status) {
            $statuses[$status->value] = (int) $counts->get($status->value, 0);
        }

        $total = array_sum($statuses);
        $finished = array_sum(array_map(
            static fn (CampaignContactStatus $status): int => $statuses[$status->value],
            CampaignContactStatus::terminal(),
        ));
        $contacts = $campaign->contacts()
            ->orderBy('id')
            ->paginate(50, ['*'], 'contacts_page', $contactsPage);

        return [
            'campaign' => [
                'id' => $campaign->getKey(),
                'name' => $campaign->name,
                'status' => $campaign->status->value,
                'outbound_number' => $campaign->outbound_number,
                'agent' => [
                    'id' => $campaign->agent->getKey(),
                    'name' => $campaign->agent->name,
                ],
                'created_at' => $campaign->created_at,
                'started_at' => $campaign->started_at,
                'completed_at' => $campaign->completed_at,
                'stopped_at' => $campaign->stopped_at,
            ],
            'progress' => [
                'total' => $total,
                'finished' => $finished,
                'percent' => $total === 0 ? 0 : (int) floor($finished / $total * 100),
                'statuses' => $statuses,
            ],
            'contacts' => $contacts->through(static fn (CampaignContact $contact): array => [
                'id' => $contact->getKey(),
                'phone' => $contact->phone,
                'name' => $contact->name,
                'context' => $contact->context,
                'custom_data' => $contact->custom_data,
                'status' => $contact->status->value,
                'attempts' => $contact->attempts,
                'duration_seconds' => $contact->duration_seconds,
                'failure_reason' => $contact->failure_reason,
                'started_at' => $contact->started_at,
                'ended_at' => $contact->ended_at,
            ]),
        ];
    }

    public function pause(Campaign $campaign): Campaign
    {
        Gate::authorize('update', $campaign);

        return DB::transaction(function () use ($campaign): Campaign {
            $campaign = Campaign::query()->lockForUpdate()->findOrFail($campaign->getKey());

            if (! in_array($campaign->status, [CampaignStatus::Queued, CampaignStatus::Running], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only queued or running campaigns can be paused.',
                ]);
            }

            $campaign->update(['status' => CampaignStatus::Paused]);

            $this->audit->log('campaign.paused', "Campaign '{$campaign->name}' paused.", $campaign);

            return $campaign->fresh('agent:id,name');
        });
    }

    public function resume(Campaign $campaign): Campaign
    {
        Gate::authorize('update', $campaign);

        $campaign = DB::transaction(function () use ($campaign): Campaign {
            $campaign = Campaign::query()->lockForUpdate()->findOrFail($campaign->getKey());

            if ($campaign->status !== CampaignStatus::Paused) {
                throw ValidationException::withMessages([
                    'status' => 'Only paused campaigns can be resumed.',
                ]);
            }

            $campaign->update([
                'status' => CampaignStatus::Running,
                'started_at' => $campaign->started_at ?? now(),
            ]);

            return $campaign->fresh('agent:id,name');
        });

        DispatchCampaignContacts::dispatch($campaign->getKey());

        $this->audit->log('campaign.resumed', "Campaign '{$campaign->name}' resumed.", $campaign);

        return $campaign->fresh('agent:id,name');
    }

    public function stop(Campaign $campaign): Campaign
    {
        Gate::authorize('update', $campaign);

        return DB::transaction(function () use ($campaign): Campaign {
            $campaign = Campaign::query()->lockForUpdate()->findOrFail($campaign->getKey());

            if (! in_array($campaign->status, CampaignStatus::active(), true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only active campaigns can be stopped.',
                ]);
            }

            $campaign->update([
                'status' => CampaignStatus::Stopped,
                'stopped_at' => now(),
            ]);
            $campaign->contacts()
                ->where('status', CampaignContactStatus::Pending->value)
                ->update([
                    'status' => CampaignContactStatus::Cancelled->value,
                    'ended_at' => now(),
                    'updated_at' => now(),
                ]);

            $this->audit->log('campaign.stopped', "Campaign '{$campaign->name}' stopped.", $campaign);

            return $campaign->fresh('agent:id,name');
        });
    }

    public function exportReport(Campaign $campaign): StreamedResponse
    {
        Gate::authorize('view', $campaign);

        return response()->streamDownload(function () use ($campaign): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                throw new \RuntimeException('Unable to open the campaign report stream.');
            }

            try {
                if (fputcsv($stream, [
                    'Phone',
                    'Name',
                    'Context',
                    'Custom data',
                    'Status',
                    'Attempts',
                    'Duration seconds',
                    'Failure reason',
                    'Started at',
                    'Ended at',
                ], ',', '"', '') === false) {
                    throw new \RuntimeException('Unable to write the campaign report header.');
                }

                $campaign->contacts()->orderBy('id')->chunkById(500, function ($contacts) use ($stream): void {
                    foreach ($contacts as $contact) {
                        $row = [
                            $this->safeCsvCell($contact->phone),
                            $this->safeCsvCell($contact->name),
                            $this->safeCsvCell($contact->context),
                            $this->safeCsvCell(json_encode($contact->custom_data, JSON_THROW_ON_ERROR)),
                            $contact->status->value,
                            $contact->attempts,
                            $contact->duration_seconds,
                            $this->safeCsvCell($contact->failure_reason),
                            $contact->started_at?->toDateTimeString(),
                            $contact->ended_at?->toDateTimeString(),
                        ];

                        if (fputcsv($stream, $row, ',', '"', '') === false) {
                            throw new \RuntimeException('Unable to write a campaign report row.');
                        }
                    }
                });
            } finally {
                fclose($stream);
            }
        }, "campaign-{$campaign->getKey()}-report.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  list<string>  $phones
     * @return list<string>
     */
    private function conflictingPhones(Organization $organization, array $phones): array
    {
        if ($phones === []) {
            return [];
        }

        return CampaignContact::query()
            ->where('organization_id', $organization->getKey())
            ->whereIn('phone', $phones)
            ->whereHas('campaign', fn (Builder $query): Builder => $query
                ->whereIn('status', CampaignStatus::activeValues()))
            ->distinct()
            ->orderBy('phone')
            ->pluck('phone')
            ->all();
    }

    private function activeOrganizationFor(User $user): Organization
    {
        $organization = $user->ownedOrganization()->first();

        if (
            ! $organization
            || $organization->trashed()
            || $organization->status !== OrganizationStatus::Active
        ) {
            abort(403);
        }

        return $organization;
    }

    private function safeCsvCell(?string $value): ?string
    {
        if ($value !== null && preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
