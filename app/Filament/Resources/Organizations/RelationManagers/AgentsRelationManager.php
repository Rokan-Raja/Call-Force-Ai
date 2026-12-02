<?php

namespace App\Filament\Resources\Organizations\RelationManagers;

use App\Enums\AgentCallType;
use App\Enums\AgentDirection;
use App\Enums\AgentStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AgentsRelationManager extends RelationManager
{
    protected static string $relationship = 'agents';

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
            ->defaultSort('created_at', 'desc');
    }
}
