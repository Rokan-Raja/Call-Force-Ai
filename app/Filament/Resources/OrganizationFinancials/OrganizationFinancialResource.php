<?php

namespace App\Filament\Resources\OrganizationFinancials;

use App\Filament\Resources\OrganizationFinancials\Pages\ListOrganizationFinancials;
use App\Models\Organization;
use App\Services\FinanceReportService;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class OrganizationFinancialResource extends Resource
{
    protected static ?string $model = Organization::class;

    protected static ?string $slug = 'organization-financials';

    protected static ?string $navigationLabel = 'Organization totals';

    protected static ?string $navigationIcon = 'heroicon-o-chart-pie';

    protected static ?string $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 20;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Organization')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('revenue_total')
                    ->label('Revenue')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                Tables\Columns\TextColumn::make('cost_total')
                    ->label('Cost')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                Tables\Columns\TextColumn::make('profit_total')
                    ->label('Profit / loss')
                    ->numeric(decimalPlaces: 2)
                    ->color(fn (string $state): string => match (true) {
                        (float) $state > 0 => 'success',
                        (float) $state < 0 => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('margin_percent')
                    ->label('Margin')
                    ->numeric(decimalPlaces: 2)
                    ->suffix('%')
                    ->placeholder('N/A')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('profitability')
                    ->label('Result')
                    ->options([
                        'profit' => 'Profit',
                        'loss' => 'Loss',
                        'break_even' => 'Break-even',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'profit' => $query->whereRaw('COALESCE(finance_totals.profit_total, 0) > 0'),
                        'loss' => $query->whereRaw('COALESCE(finance_totals.profit_total, 0) < 0'),
                        'break_even' => $query->whereRaw('COALESCE(finance_totals.profit_total, 0) = 0'),
                        default => $query,
                    }),
            ])
            ->defaultSort('profit_total', 'desc')
            ->persistFiltersInSession();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganizationFinancials::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return app(FinanceReportService::class)->organizationTotalsQuery();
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
