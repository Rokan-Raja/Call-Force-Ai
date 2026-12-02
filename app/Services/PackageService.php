<?php

namespace App\Services;

use App\Enums\PackageStatus;
use App\Models\Package;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PackageService
{
    public function create(array $data): Package
    {
        Gate::authorize('create', Package::class);

        return Package::query()->create($data);
    }

    public function update(Package $package, array $data): Package
    {
        Gate::authorize('update', $package);

        $package->update($data);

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
    }
}
