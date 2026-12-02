<?php

namespace App\Filament\Widgets;

use App\Services\DashboardMetricsService;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;

class DashboardChart extends ChartWidget
{
    protected static ?string $heading = 'Revenue vs cost';

    protected static ?string $description = 'Monthly totals for the last 12 months. Months without calls show zero values.';

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Filament::auth()->user()?->can('view-dashboard') ?? false;
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $months = app(DashboardMetricsService::class)->monthlyFinancials();

        return [
            'datasets' => [
                [
                    'label' => 'Revenue',
                    'data' => array_column($months, 'revenue'),
                    'borderColor' => '#2563eb',
                    'backgroundColor' => '#2563eb',
                ],
                [
                    'label' => 'Cost',
                    'data' => array_column($months, 'cost'),
                    'borderColor' => '#f97316',
                    'backgroundColor' => '#f97316',
                ],
            ],
            'labels' => array_column($months, 'month'),
        ];
    }
}
