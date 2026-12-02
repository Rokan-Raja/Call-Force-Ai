<?php

namespace App\Filament\Resources\Packages;

use App\Enums\PackageStatus;
use App\Models\Package;
use App\Services\PackageService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class PackageResource extends Resource
{
    protected static ?string $model = Package::class;

    protected static ?string $slug = 'packages';

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Billing';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Package details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(150)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Textarea::make('description')
                            ->maxLength(1000)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('price')
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(999999999999.99)
                            ->step('0.01')
                            ->rules(['required', 'decimal:0,2'])
                            ->required(),
                        Forms\Components\TextInput::make('credits')
                            ->label('Credits given')
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(999999999999.99)
                            ->step('0.01')
                            ->rules(['required', 'decimal:0,2'])
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->options(PackageStatus::options())
                            ->required()
                            ->default(PackageStatus::Active->value),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('price')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                Tables\Columns\TextColumn::make('credits')
                    ->label('Credits given')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (PackageStatus $state): string => $state->label())
                    ->color(fn (PackageStatus $state): string => $state === PackageStatus::Active ? 'success' : 'gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('purchases_count')
                    ->counts('purchases')
                    ->label('Purchases')
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(PackageStatus::options()),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('activate')
                    ->label('Activate')
                    ->color('success')
                    ->visible(fn (Package $record): bool => Gate::allows('manage-packages') && ! $record->trashed() && $record->status !== PackageStatus::Active)
                    ->action(fn (Package $record) => app(PackageService::class)
                        ->setStatus([$record], PackageStatus::Active)),
                Tables\Actions\Action::make('deactivate')
                    ->label('Deactivate')
                    ->color('warning')
                    ->visible(fn (Package $record): bool => Gate::allows('manage-packages') && ! $record->trashed() && $record->status !== PackageStatus::Inactive)
                    ->action(fn (Package $record) => app(PackageService::class)
                        ->setStatus([$record], PackageStatus::Inactive)),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Activate selected')
                        ->visible(fn (): bool => Gate::allows('manage-packages'))
                        ->requiresConfirmation()
                        ->action(fn ($records) => app(PackageService::class)
                            ->setStatus($records, PackageStatus::Active)),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Deactivate selected')
                        ->visible(fn (): bool => Gate::allows('manage-packages'))
                        ->requiresConfirmation()
                        ->action(fn ($records) => app(PackageService::class)
                            ->setStatus($records, PackageStatus::Inactive)),
                    Tables\Actions\BulkAction::make('delete')
                        ->label('Delete selected')
                        ->color('danger')
                        ->visible(fn (): bool => Gate::allows('manage-packages'))
                        ->requiresConfirmation()
                        ->action(fn ($records) => app(PackageService::class)
                            ->softDeleteMany($records)),
                    Tables\Actions\BulkAction::make('restore')
                        ->label('Restore selected')
                        ->color('success')
                        ->visible(fn (): bool => Gate::allows('manage-packages'))
                        ->requiresConfirmation()
                        ->action(fn ($records) => app(PackageService::class)
                            ->restoreMany($records)),
                ]),
            ])
            ->defaultSort('updated_at', 'desc')
            ->persistFiltersInSession();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPackages::route('/'),
            'create' => Pages\CreatePackage::route('/create'),
            'edit' => Pages\EditPackage::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('purchases');
    }

    public static function canViewAny(): bool
    {
        return Gate::allows('viewAny', Package::class);
    }
}
