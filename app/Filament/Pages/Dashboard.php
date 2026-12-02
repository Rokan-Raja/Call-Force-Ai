<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\DashboardChart;
use App\Filament\Widgets\DashboardStats;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Platform dashboard';

    public function getWidgets(): array
    {
        return [
            DashboardStats::class,
            DashboardChart::class,
        ];
    }

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user?->can('view-dashboard') ?? false;
    }
}
