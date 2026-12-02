<?php

namespace App\Filament\Resources\CallTransactions;

use App\Filament\Resources\CallTransactions\Pages\ListCallTransactions;
use App\Models\CallTransaction;
use App\Services\FinanceReportService;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class CallTransactionResource extends Resource
{
    protected static ?string $model = CallTransaction::class;

    protected static ?string $slug = 'call-transactions';

    protected static ?string $navigationLabel = 'Call ledger';

    protected static ?string $navigationIcon = 'heroicon-o-table-cells';

    protected static ?string $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 10;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('occurred_at')
                    ->label('Date')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('organization.name')
                    ->label('Organization')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('agent.name')
                    ->label('Agent')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('revenue')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                Tables\Columns\TextColumn::make('cost')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                Tables\Columns\TextColumn::make('profit')
                    ->numeric(decimalPlaces: 2)
                    ->color(fn (string $state): string => match (true) {
                        (float) $state > 0 => 'success',
                        (float) $state < 0 => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('organization_id')
                    ->label('Organization')
                    ->relationship(
                        'organization',
                        'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->withTrashed()->orderBy('name'),
                    )
                    ->searchable(),
                Tables\Filters\SelectFilter::make('agent_id')
                    ->label('Agent')
                    ->relationship(
                        'agent',
                        'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->withTrashed()->orderBy('name'),
                    )
                    ->searchable(),
                Tables\Filters\Filter::make('occurred_at')
                    ->label('Call date')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('From'),
                        Forms\Components\DatePicker::make('until')->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (filled($data['from'] ?? null)) {
                            $query->where(
                                'call_transactions.occurred_at',
                                '>=',
                                Carbon::parse($data['from'])->startOfDay(),
                            );
                        }

                        if (filled($data['until'] ?? null)) {
                            $query->where(
                                'call_transactions.occurred_at',
                                '<',
                                Carbon::parse($data['until'])->addDay()->startOfDay(),
                            );
                        }

                        return $query;
                    }),
                Tables\Filters\SelectFilter::make('profitability')
                    ->label('Result')
                    ->options([
                        'profit' => 'Profit',
                        'loss' => 'Loss',
                        'break_even' => 'Break-even',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'profit' => $query->where('call_transactions.profit', '>', 0),
                        'loss' => $query->where('call_transactions.profit', '<', 0),
                        'break_even' => $query->where('call_transactions.profit', '=', 0),
                        default => $query,
                    }),
            ])
            ->headerActions([
                Tables\Actions\Action::make('export')
                    ->label('Export CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (ListCallTransactions $livewire) => app(FinanceReportService::class)
                        ->exportCallLedger($livewire->getTableQueryForExport())),
            ])
            ->defaultSort('occurred_at', 'desc')
            ->persistFiltersInSession();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCallTransactions::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return app(FinanceReportService::class)->callLedgerQuery();
    }

    public static function canViewAny(): bool
    {
        return Gate::allows('view-finance');
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
