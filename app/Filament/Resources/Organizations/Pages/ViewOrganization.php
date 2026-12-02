<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Resources\Organizations\OrganizationResource;
use App\Models\Organization;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ViewOrganization extends ViewRecord
{
    protected static string $resource = OrganizationResource::class;

    protected function resolveRecord(int|string $key): Model
    {
        return Organization::query()
            ->with([
                'wallet.transactions' => fn (HasMany $query): HasMany => $query->latest()->limit(10),
            ])
            ->findOrFail($key);
    }
}
