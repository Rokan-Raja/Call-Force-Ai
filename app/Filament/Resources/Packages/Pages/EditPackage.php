<?php

namespace App\Filament\Resources\Packages\Pages;

use App\Filament\Resources\Packages\PackageResource;
use App\Models\Package;
use App\Services\PackageService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPackage extends EditRecord
{
    protected static string $resource = PackageResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(PackageService::class)->update($record, $data);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Package $record */
        $record = $this->getRecord();

        return [
            ...$data,
            'status' => $record->status->value,
        ];
    }
}
