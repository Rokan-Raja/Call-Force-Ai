<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Resources\Organizations\OrganizationResource;
use App\Models\Agent;
use App\Services\OrganizationService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateOrganization extends CreateRecord
{
    protected static string $resource = OrganizationResource::class;

    /** @var list<int> */
    protected array $agentIds = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->agentIds = array_map('intval', $data['agent_ids'] ?? []);
        unset($data['agent_ids']);

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(OrganizationService::class)->create($data);
    }

    protected function afterCreate(): void
    {
        if ($this->agentIds === []) {
            return;
        }

        Agent::query()
            ->whereIn('id', $this->agentIds)
            ->update(['organization_id' => $this->record->getKey()]);
    }
}
