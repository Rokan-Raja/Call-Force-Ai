<?php

namespace App\Filament\Widgets;

use App\Services\DashboardMetricsService;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardStats extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return Filament::auth()->user()?->can('view-dashboard') ?? false;
    }

    protected function getStats(): array
    {
        $metrics = app(DashboardMetricsService::class)->summary();
        $financials = $metrics['financials_this_month'];

        return [
            Stat::make('Active organizations', $metrics['organizations']['active']),
            Stat::make('Inactive organizations', $metrics['organizations']['inactive']),
            Stat::make('Active agents', $metrics['agents']['active']),
            Stat::make('Inactive agents', $metrics['agents']['inactive']),
            Stat::make('Calls this month', $metrics['calls_this_month']),
            Stat::make('Revenue this month', number_format($financials['revenue'], 2)),
            Stat::make('Cost this month', number_format($financials['cost'], 2)),
            Stat::make('Profit this month', number_format($financials['profit'], 2))
                ->color($financials['profit'] >= 0 ? 'success' : 'danger'),
        ];
    }
}
