<?php

namespace App\Services;

use App\Enums\OrganizationStatus;
use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrganizationService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function create(array $data): Organization
    {
        Gate::authorize('create', Organization::class);
        $this->validateOwnerAssignment($data['owner_user_id'] ?? null);

        return DB::transaction(function () use ($data): Organization {
            $organization = Organization::query()->create($data);
            $organization->wallet()->create(['balance' => '0.00']);

            $this->audit->log('organization.created', "Organization '{$organization->name}' created.", $organization);

            return $organization->load('wallet');
        });
    }

    public function update(Organization $organization, array $data): Organization
    {
        Gate::authorize('update', $organization);
        $this->validateOwnerAssignment($data['owner_user_id'] ?? null, $organization);

        return DB::transaction(function () use ($organization, $data): Organization {
            $organization->update($data);

            $this->audit->log('organization.updated', "Organization '{$organization->name}' updated.", $organization);

            return $organization->refresh();
        });
    }

    private function validateOwnerAssignment(mixed $ownerUserId, ?Organization $organization = null): void
    {
        if ($ownerUserId === null || $ownerUserId === '') {
            return;
        }

        if (! is_int($ownerUserId) && (! is_string($ownerUserId) || ! ctype_digit($ownerUserId))) {
            throw ValidationException::withMessages([
                'owner_user_id' => 'Select an unassigned client account.',
            ]);
        }

        $validClient = User::query()
            ->whereKey($ownerUserId)
            ->where('role', UserRole::Client->value)
            ->exists();
        $alreadyAssigned = Organization::withTrashed()
            ->where('owner_user_id', $ownerUserId)
            ->when($organization, fn (Builder $query): Builder => $query->whereKeyNot($organization->getKey()))
            ->exists();

        if (! $validClient || $alreadyAssigned) {
            throw ValidationException::withMessages([
                'owner_user_id' => 'Select an unassigned client account.',
            ]);
        }
    }

    /**
     * @param  iterable<Organization>  $organizations
     */
    public function setStatus(iterable $organizations, OrganizationStatus $status): void
    {
        Gate::authorize('manage-organizations');

        $ids = collect($organizations)->map(
            static fn (Organization $organization): int => $organization->getKey(),
        )->all();

        if ($ids === []) {
            return;
        }

        DB::transaction(function () use ($ids, $status): void {
            Organization::query()
                ->whereKey($ids)
                ->whereNull('deleted_at')
                ->update([
                    'status' => $status->value,
                    'updated_at' => now(),
                ]);
        });

        $this->audit->log('organization.status_changed', 'Organization status changed.', properties: [
            'organization_ids' => $ids,
            'status' => $status->value,
        ]);
    }

    /**
     * @param  iterable<Organization>  $organizations
     */
    public function softDeleteMany(iterable $organizations): void
    {
        Gate::authorize('manage-organizations');

        DB::transaction(function () use ($organizations): void {
            foreach ($organizations as $organization) {
                if (! $organization->trashed()) {
                    $organization->delete();
                }
            }
        });

        $this->audit->log('organization.deleted', 'Organizations soft deleted.', properties: [
            'organization_ids' => collect($organizations)->map(fn (Organization $organization): int => $organization->getKey())->all(),
        ]);
    }

    /**
     * @param  iterable<Organization>  $organizations
     */
    public function restoreMany(iterable $organizations): void
    {
        Gate::authorize('manage-organizations');

        DB::transaction(function () use ($organizations): void {
            foreach ($organizations as $organization) {
                if ($organization->trashed()) {
                    $organization->restore();
                }
            }
        });

        $this->audit->log('organization.restored', 'Organizations restored.', properties: [
            'organization_ids' => collect($organizations)->map(fn (Organization $organization): int => $organization->getKey())->all(),
        ]);
    }

    public function exportCsv(Builder $query): StreamedResponse
    {
        Gate::authorize('view-organizations');

        $organizations = $query
            ->leftJoin('wallets as organization_wallets', 'organization_wallets.organization_id', '=', 'organizations.id')
            ->select([
                'organizations.id',
                'organizations.name',
                'organizations.status',
                'organizations.contact_name',
                'organizations.contact_email',
                'organizations.contact_phone',
                'organizations.sms_enabled',
                'organizations.call_transfer_enabled',
                'organizations.caller_memory_enabled',
                'organizations.created_at',
                'organization_wallets.balance as wallet_balance',
                DB::raw('(SELECT COUNT(*) FROM agents WHERE agents.organization_id = organizations.id AND agents.deleted_at IS NULL) AS agents_count'),
            ]);

        return response()->streamDownload(function () use ($organizations): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            try {
                if (fputcsv($stream, [
                    'ID',
                    'Name',
                    'Status',
                    'Contact name',
                    'Contact email',
                    'Contact phone',
                    'SMS enabled',
                    'Call transfer enabled',
                    'Caller memory enabled',
                    'Agents',
                    'Wallet balance',
                    'Created at',
                ], ',', '"', '') === false) {
                    throw new \RuntimeException('Unable to write the CSV header.');
                }

                foreach ($organizations->cursor() as $organization) {
                    $row = [
                        $organization->id,
                        $this->safeCsvCell($organization->name),
                        $organization->status instanceof OrganizationStatus
                            ? $organization->status->value
                            : $organization->status,
                        $this->safeCsvCell($organization->contact_name),
                        $this->safeCsvCell($organization->contact_email),
                        $this->safeCsvCell($organization->contact_phone),
                        $organization->sms_enabled ? 'Yes' : 'No',
                        $organization->call_transfer_enabled ? 'Yes' : 'No',
                        $organization->caller_memory_enabled ? 'Yes' : 'No',
                        $organization->agents_count,
                        $organization->wallet_balance ?? '0.00',
                        $organization->created_at?->toDateTimeString(),
                    ];

                    if (fputcsv($stream, $row, ',', '"', '') === false) {
                        throw new \RuntimeException('Unable to write an organization CSV row.');
                    }
                }
            } finally {
                fclose($stream);
            }
        }, 'organizations-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function safeCsvCell(?string $value): ?string
    {
        if ($value !== null && preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
