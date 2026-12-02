<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Resources\Organizations\OrganizationResource;
use App\Models\Agent;
use App\Services\OrganizationService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditOrganization extends EditRecord
{
    protected static string $resource = OrganizationResource::class;

    /** @var list<int> */
    protected array $agentIds = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['agent_ids'] = Agent::query()
            ->where('organization_id', $this->record->getKey())
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->agentIds = array_map('intval', $data['agent_ids'] ?? []);
        unset($data['agent_ids']);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(OrganizationService::class)->update($record, $data);
    }

    protected function afterSave(): void
    {
        if ($this->agentIds === []) {
            return;
        }

        Agent::query()
            ->whereIn('id', $this->agentIds)
            ->update(['organization_id' => $this->record->getKey()]);
    }
}
