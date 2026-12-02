<?php

namespace App\Filament\Resources\Organizations\RelationManagers;

use App\Enums\AgentCallType;
use App\Enums\AgentDirection;
use App\Enums\AgentStatus;
use App\Models\Agent;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class AgentsRelationManager extends RelationManager
{
    protected static string $relationship = 'agents';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('viewAgents');
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->required()
                ->maxLength(255),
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
                ->required(),
            Forms\Components\TagsInput::make('languages')
                ->required()
                ->default(['en'])
                ->splitKeys([','])
                ->nestedRecursiveRules(['string', 'max:10', 'regex:/^[a-z]{2}(?:-[A-Z]{2})?$/'])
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
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('phone_number')->placeholder('Not set'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (AgentStatus $state): string => $state->label()),
                Tables\Columns\TextColumn::make('direction')
                    ->badge()
                    ->formatStateUsing(fn (AgentDirection $state): string => $state->label()),
                Tables\Columns\TextColumn::make('call_type')
                    ->label('Call type')
                    ->badge()
                    ->formatStateUsing(fn (AgentCallType $state): string => $state->label()),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->visible(fn (): bool => Gate::allows('create', Agent::class)),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn (): bool => Gate::allows('manage-agents')),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (): bool => Gate::allows('manage-agents')),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
