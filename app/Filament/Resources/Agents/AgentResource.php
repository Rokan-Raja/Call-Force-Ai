<?php

namespace App\Filament\Resources\Agents;

use App\Enums\AgentCallType;
use App\Enums\AgentDirection;
use App\Enums\AgentStatus;
use App\Models\Agent;
use App\Services\AgentService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AgentResource extends Resource
{
    protected static ?string $model = Agent::class;

    protected static ?string $slug = 'agents';

    protected static ?string $navigationIcon = 'heroicon-o-microphone';

    protected static ?string $navigationGroup = 'Platform management';

    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Agent')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('organization_id')
                            ->relationship(
                                'organization',
                                'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->orderBy('name'),
                            )
                            ->searchable()
                            ->required()
                            ->rule(Rule::exists('organizations', 'id')->whereNull('deleted_at')),
                        Forms\Components\TextInput::make('phone_number')
                            ->label('Phone number (E.164)')
                            ->tel()
                            ->required()
                            ->regex('/^\+[1-9]\d{1,14}$/')
                            ->maxLength(16)
                            ->helperText('Use international format, for example +12025550123.'),
                        Forms\Components\Select::make('voice')
                            ->label('Voice identifier')
                            ->options(fn (): array => Agent::query()
                                ->whereNotNull('voice')
                                ->distinct()
                                ->orderBy('voice')
                                ->pluck('voice', 'voice')
                                ->all())
                            ->searchable()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('voice')
                                    ->label('Voice identifier')
                                    ->required()
                                    ->maxLength(100),
                            ])
                            ->createOptionUsing(fn (array $data): string => $data['voice'])
                            ->required(),
                        Forms\Components\TagsInput::make('languages')
                            ->required()
                            ->default(['en'])
                            ->splitKeys([','])
                            ->nestedRecursiveRules([
                                'string',
                                'max:10',
                                'regex:/^[a-z]{2}(?:-[A-Z]{2})?$/',
                            ])
                            ->helperText('Enter one or more language codes, such as en or en-US.'),
                        Forms\Components\Select::make('status')
                            ->options(AgentStatus::options())
                            ->required()
                            ->default(AgentStatus::Active->value),
                        Forms\Components\Select::make('direction')
                            ->options(AgentDirection::options())
                            ->required()
                            ->default(AgentDirection::Inbound->value),
                        Forms\Components\Select::make('call_type')
                            ->label('Call type')
                            ->options(AgentCallType::options())
                            ->required()
                            ->default(AgentCallType::Web->value),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Call transfer')
                    ->schema([
                        Forms\Components\Toggle::make('transfer_enabled')
                            ->label('Enable call transfer')
                            ->live(),
                        Forms\Components\TextInput::make('transfer_number')
                            ->label('Transfer number (E.164)')
                            ->tel()
                            ->visible(fn (Get $get): bool => (bool) $get('transfer_enabled'))
                            ->required(fn (Get $get): bool => (bool) $get('transfer_enabled'))
                            ->regex('/^\+[1-9]\d{1,14}$/')
                            ->maxLength(16),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(['name', 'phone_number', 'voice'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('organization.name')
                    ->label('Organization')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('phone_number')
                    ->searchable()
                    ->placeholder('Not set')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('voice')
                    ->placeholder('Not set')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (AgentStatus $state): string => $state->label())
                    ->color(fn (AgentStatus $state): string => $state === AgentStatus::Active ? 'success' : 'gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('direction')
                    ->badge()
                    ->formatStateUsing(fn (AgentDirection $state): string => $state->label()),
                Tables\Columns\TextColumn::make('call_type')
                    ->label('Call type')
                    ->badge()
                    ->formatStateUsing(fn (AgentCallType $state): string => $state->label()),
                Tables\Columns\IconColumn::make('transfer_enabled')
                    ->label('Transfer')
                    ->boolean(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('organization_id')
                    ->label('Organization')
                    ->relationship('organization', 'name')
                    ->searchable(),
                Tables\Filters\SelectFilter::make('status')
                    ->options(AgentStatus::options()),
                Tables\Filters\SelectFilter::make('direction')
                    ->options(AgentDirection::options()),
                Tables\Filters\SelectFilter::make('call_type')
                    ->label('Call type')
                    ->options(AgentCallType::options()),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('activate')
                    ->label('Activate')
                    ->color('success')
                    ->visible(fn (Agent $record): bool => Gate::allows('manage-agents') && ! $record->trashed() && $record->status !== AgentStatus::Active)
                    ->action(fn (Agent $record) => app(AgentService::class)
                        ->setStatus([$record], AgentStatus::Active)),
                Tables\Actions\Action::make('deactivate')
                    ->label('Deactivate')
                    ->color('warning')
                    ->visible(fn (Agent $record): bool => Gate::allows('manage-agents') && ! $record->trashed() && $record->status !== AgentStatus::Inactive)
                    ->action(fn (Agent $record) => app(AgentService::class)
                        ->setStatus([$record], AgentStatus::Inactive)),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Activate selected')
                        ->visible(fn (): bool => Gate::allows('manage-agents'))
                        ->requiresConfirmation()
                        ->action(fn ($records) => app(AgentService::class)
                            ->setStatus($records, AgentStatus::Active)),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Deactivate selected')
                        ->visible(fn (): bool => Gate::allows('manage-agents'))
                        ->requiresConfirmation()
                        ->action(fn ($records) => app(AgentService::class)
                            ->setStatus($records, AgentStatus::Inactive)),
                    Tables\Actions\BulkAction::make('delete')
                        ->label('Delete selected')
                        ->color('danger')
                        ->visible(fn (): bool => Gate::allows('manage-agents'))
                        ->requiresConfirmation()
                        ->action(fn ($records) => app(AgentService::class)
                            ->softDeleteMany($records)),
                    Tables\Actions\BulkAction::make('restore')
                        ->label('Restore selected')
                        ->color('success')
                        ->visible(fn (): bool => Gate::allows('manage-agents'))
                        ->requiresConfirmation()
                        ->action(fn ($records) => app(AgentService::class)
                            ->restoreMany($records)),
                ]),
            ])
            ->defaultSort('updated_at', 'desc')
            ->persistFiltersInSession();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAgents::route('/'),
            'create' => Pages\CreateAgent::route('/create'),
            'edit' => Pages\EditAgent::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('organization');
    }

    public static function canViewAny(): bool
    {
        return Gate::allows('viewAny', Agent::class);
    }
}
