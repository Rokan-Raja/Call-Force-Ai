<?php

namespace App\Filament\Resources\Agents\Pages;

use App\Filament\Resources\Agents\AgentResource;
use App\Services\AgentService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditAgent extends EditRecord
{
    protected static string $resource = AgentResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(AgentService::class)->update($record, $data);
    }
}
