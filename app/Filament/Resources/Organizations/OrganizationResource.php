<?php

namespace App\Filament\Resources\Organizations;

use App\Enums\OrganizationStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Organizations\RelationManagers\AgentsRelationManager;
use App\Models\Agent;
use App\Models\Organization;
use App\Models\User;
use App\Services\OrganizationService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class OrganizationResource extends Resource
{
    protected static ?string $model = Organization::class;

    protected static ?string $slug = 'organizations';

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Platform management';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Organization')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('owner_user_id')
                            ->label('Client account')
                            ->placeholder('Unassigned')
                            ->searchable()
                            ->options(function (?Organization $record): array {
                                return User::query()
                                    ->where('role', UserRole::Client->value)
                                    ->where(function (Builder $query) use ($record): void {
                                        $query->whereDoesntHave('ownedOrganization');

                                        if ($record?->owner_user_id) {
                                            $query->orWhere('id', $record->owner_user_id);
                                        }
                                    })
                                    ->orderBy('name')
                                    ->get()
                                    ->mapWithKeys(fn (User $user): array => [
                                        $user->getKey() => "{$user->name} ({$user->email})",
                                    ])
                                    ->all();
                            })
                            ->helperText('A client account can own only one organization.'),
                        Forms\Components\Select::make('status')
                            ->options(OrganizationStatus::options())
                            ->required()
                            ->default(OrganizationStatus::Active->value),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Agents')
                    ->description('Select one or more agents to assign to this organization.')
                    ->schema([
                        Forms\Components\Select::make('agent_ids')
                            ->label('Agents')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->options(fn (): array => Agent::query()
                                ->with('organization:id,name')
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (Agent $agent): array => [
                                    $agent->getKey() => $agent->organization?->name
                                        ? "{$agent->name} ({$agent->organization->name})"
                                        : $agent->name,
                                ])
                                ->all())
                            ->helperText('Selecting an agent assigns it to this organization.'),
                    ])
                    ->columns(1),
                Forms\Components\Section::make('Primary contact')
                    ->schema([
                        Forms\Components\TextInput::make('contact_name')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('contact_email')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('contact_phone')
                            ->tel()
                            ->maxLength(32),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Features')
                    ->schema([
                        Forms\Components\Toggle::make('sms_enabled')
                            ->label('SMS'),
                        Forms\Components\Toggle::make('call_transfer_enabled')
                            ->label('Call transfer'),
                        Forms\Components\Toggle::make('caller_memory_enabled')
                            ->label('Caller memory'),
                    ])
                    ->columns(3),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Organization')
                    ->schema([
                        Infolists\Components\TextEntry::make('name'),
                        Infolists\Components\TextEntry::make('owner.name')
                            ->label('Client account')
                            ->placeholder('Unassigned'),
                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn (OrganizationStatus $state): string => $state->label()),
                        Infolists\Components\TextEntry::make('contact_name')
                            ->placeholder('Not provided'),
                        Infolists\Components\TextEntry::make('contact_email')
                            ->placeholder('Not provided'),
                        Infolists\Components\TextEntry::make('contact_phone')
                            ->placeholder('Not provided'),
                        Infolists\Components\IconEntry::make('sms_enabled')->boolean(),
                        Infolists\Components\IconEntry::make('call_transfer_enabled')->boolean(),
                        Infolists\Components\IconEntry::make('caller_memory_enabled')->boolean(),
                    ])
                    ->columns(3),
                Infolists\Components\Section::make('Wallet')
                    ->schema([
                        Infolists\Components\TextEntry::make('wallet.balance')
                            ->numeric(decimalPlaces: 2)
                            ->placeholder('0.00'),
                    ]),
                Infolists\Components\Section::make('Recent wallet transactions')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('wallet.transactions')
                            ->schema([
                                Infolists\Components\TextEntry::make('type')->badge(),
                                Infolists\Components\TextEntry::make('amount')->numeric(decimalPlaces: 2),
                                Infolists\Components\TextEntry::make('balance_after')->numeric(decimalPlaces: 2),
                                Infolists\Components\TextEntry::make('description')
                                    ->placeholder('No description'),
                                Infolists\Components\TextEntry::make('created_at')->dateTime(),
                            ])
                            ->columns(5),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(['name', 'contact_name', 'contact_email'])
                    ->sortable()
                    ->url(fn (Organization $record): string => static::getUrl('view', ['record' => $record])),
                Tables\Columns\TextColumn::make('owner.name')
                    ->label('Client account')
                    ->searchable()
                    ->placeholder('Unassigned')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('contact_email')
                    ->label('Contact email')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (OrganizationStatus $state): string => $state->label())
                    ->color(fn (OrganizationStatus $state): string => $state === OrganizationStatus::Active ? 'success' : 'gray')
                    ->sortable(),
                Tables\Columns\IconColumn::make('sms_enabled')->label('SMS')->boolean(),
                Tables\Columns\IconColumn::make('call_transfer_enabled')->label('Transfer')->boolean(),
                Tables\Columns\IconColumn::make('caller_memory_enabled')->label('Memory')->boolean(),
                Tables\Columns\TextColumn::make('agents_count')
                    ->counts('agents')
                    ->label('Agents')
                    ->sortable(),
                Tables\Columns\TextColumn::make('wallet.balance')
                    ->label('Balance')
                    ->numeric(decimalPlaces: 2)
                    ->placeholder('0.00'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(OrganizationStatus::options()),
                Tables\Filters\Filter::make('created_at')
                    ->label('Created date')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')->label('From'),
                        Forms\Components\DatePicker::make('created_until')->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (filled($data['created_from'] ?? null)) {
                            $query->where('organizations.created_at', '>=', $data['created_from']);
                        }

                        if (filled($data['created_until'] ?? null)) {
                            $query->where('organizations.created_at', '<', Carbon::parse($data['created_until'])->addDay()->startOfDay());
                        }

                        return $query;
                    }),
                Tables\Filters\TernaryFilter::make('sms_enabled')->label('SMS'),
                Tables\Filters\TernaryFilter::make('call_transfer_enabled')->label('Call transfer'),
                Tables\Filters\TernaryFilter::make('caller_memory_enabled')->label('Caller memory'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\Action::make('export')
                    ->label('Export CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (Pages\ListOrganizations $livewire) => app(OrganizationService::class)
                        ->exportCsv($livewire->getTableQueryForExport())),
            ])
            ->actions([
                Tables\Actions\Action::make('activate')
                    ->label('Activate')
                    ->color('success')
                    ->visible(fn (Organization $record): bool => Gate::allows('manage-organizations') && ! $record->trashed() && $record->status !== OrganizationStatus::Active)
                    ->action(fn (Organization $record) => app(OrganizationService::class)
                        ->setStatus([$record], OrganizationStatus::Active)),
                Tables\Actions\Action::make('deactivate')
                    ->label('Deactivate')
                    ->color('warning')
                    ->visible(fn (Organization $record): bool => Gate::allows('manage-organizations') && ! $record->trashed() && $record->status !== OrganizationStatus::Inactive)
                    ->action(fn (Organization $record) => app(OrganizationService::class)
                        ->setStatus([$record], OrganizationStatus::Inactive)),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Activate selected')
                        ->visible(fn (): bool => Gate::allows('manage-organizations'))
                        ->requiresConfirmation()
                        ->action(fn ($records) => app(OrganizationService::class)
                            ->setStatus($records, OrganizationStatus::Active)),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Deactivate selected')
                        ->visible(fn (): bool => Gate::allows('manage-organizations'))
                        ->requiresConfirmation()
                        ->action(fn ($records) => app(OrganizationService::class)
                            ->setStatus($records, OrganizationStatus::Inactive)),
                    Tables\Actions\BulkAction::make('delete')
                        ->label('Delete selected')
                        ->color('danger')
                        ->visible(fn (): bool => Gate::allows('manage-organizations'))
                        ->requiresConfirmation()
                        ->action(fn ($records) => app(OrganizationService::class)
                            ->softDeleteMany($records)),
                    Tables\Actions\BulkAction::make('restore')
                        ->label('Restore selected')
                        ->color('success')
                        ->visible(fn (): bool => Gate::allows('manage-organizations'))
                        ->requiresConfirmation()
                        ->action(fn ($records) => app(OrganizationService::class)
                            ->restoreMany($records)),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->persistFiltersInSession();
    }

    public static function getRelations(): array
    {
        return [
            AgentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrganizations::route('/'),
            'create' => Pages\CreateOrganization::route('/create'),
            'view' => Pages\ViewOrganization::route('/{record}'),
            'edit' => Pages\EditOrganization::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('owner')
            ->with('wallet')
            ->withCount('agents');
    }

    public static function canViewAny(): bool
    {
        return Gate::allows('viewAny', Organization::class);
    }
}
