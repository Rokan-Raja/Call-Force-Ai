<?php

namespace App\Services;

use App\Enums\PackageStatus;
use App\Models\Package;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PackageService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function create(array $data): Package
    {
        Gate::authorize('create', Package::class);

        $package = Package::query()->create($data);

        $this->audit->log('package.created', "Package '{$package->name}' created.", $package);

        return $package;
    }

    public function update(Package $package, array $data): Package
    {
        Gate::authorize('update', $package);

        $package->update($data);

        $this->audit->log('package.updated', "Package '{$package->name}' updated.", $package);

        return $package->refresh();
    }

    /**
     * @param  iterable<Package>  $packages
     */
    public function setStatus(iterable $packages, PackageStatus $status): void
    {
        Gate::authorize('manage-packages');

        $ids = collect($packages)->map(
            static fn (Package $package): int => $package->getKey(),
        )->all();

        if ($ids === []) {
            return;
        }

        DB::transaction(function () use ($ids, $status): void {
            Package::query()
                ->whereKey($ids)
                ->whereNull('deleted_at')
                ->update([
                    'status' => $status->value,
                    'updated_at' => now(),
                ]);
        });

        $this->audit->log('package.status_changed', 'Package status changed.', properties: [
            'package_ids' => $ids,
            'status' => $status->value,
        ]);
    }

    /**
     * @param  iterable<Package>  $packages
     */
    public function softDeleteMany(iterable $packages): void
    {
        Gate::authorize('manage-packages');

        DB::transaction(function () use ($packages): void {
            foreach ($packages as $package) {
                if (! $package->trashed()) {
                    $package->delete();
                }
            }
        });

        $this->audit->log('package.deleted', 'Packages soft deleted.', properties: [
            'package_ids' => collect($packages)->map(fn (Package $package): int => $package->getKey())->all(),
        ]);
    }

    /**
     * @param  iterable<Package>  $packages
     */
    public function restoreMany(iterable $packages): void
    {
        Gate::authorize('manage-packages');

        DB::transaction(function () use ($packages): void {
            foreach ($packages as $package) {
                if ($package->trashed()) {
                    $package->restore();
                }
            }
        });

        $this->audit->log('package.restored', 'Packages restored.', properties: [
            'package_ids' => collect($packages)->map(fn (Package $package): int => $package->getKey())->all(),
        ]);
    }
}
