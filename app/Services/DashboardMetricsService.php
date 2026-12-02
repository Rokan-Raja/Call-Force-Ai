<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\CallTransaction;
use App\Models\Organization;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    /**
     * @return array{
     *     organizations: array{active: int, inactive: int},
     *     agents: array{active: int, inactive: int},
     *     calls_this_month: int,
     *     financials_this_month: array{revenue: float, cost: float, profit: float},
     *     monthly_financials: array<int, array{month: string, revenue: float, cost: float}>
     * }
     */
    public function metrics(): array
    {
        $asOf = now();

        return [
            ...$this->summary($asOf),
            'monthly_financials' => $this->monthlyFinancials($asOf),
        ];
    }

    /**
     * @return array{
     *     organizations: array{active: int, inactive: int},
     *     agents: array{active: int, inactive: int},
     *     calls_this_month: int,
     *     financials_this_month: array{revenue: float, cost: float, profit: float}
     * }
     */
    public function summary(?Carbon $asOf = null): array
    {
        $monthStart = ($asOf ?? now())->copy()->startOfMonth();
        $nextMonthStart = $monthStart->copy()->addMonth();

        $monthTotals = CallTransaction::query()
            ->where('occurred_at', '>=', $monthStart)
            ->where('occurred_at', '<', $nextMonthStart)
            ->selectRaw('COUNT(*) as calls, COALESCE(SUM(revenue), 0) as revenue, COALESCE(SUM(cost), 0) as cost')
            ->first();

        $revenue = (float) $monthTotals->revenue;
        $cost = (float) $monthTotals->cost;
        $organizationCounts = $this->statusCounts(
            Organization::query()->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')
        );
        $agentCounts = $this->statusCounts(
            Agent::query()
                ->whereHas('organization')
                ->select('status')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('status')
        );

        return [
            'organizations' => [
                'active' => $organizationCounts['active'] ?? 0,
                'inactive' => $organizationCounts['inactive'] ?? 0,
            ],
            'agents' => [
                'active' => $agentCounts['active'] ?? 0,
                'inactive' => $agentCounts['inactive'] ?? 0,
            ],
            'calls_this_month' => (int) $monthTotals->calls,
            'financials_this_month' => [
                'revenue' => round($revenue, 2),
                'cost' => round($cost, 2),
                'profit' => round($revenue - $cost, 2),
            ],
        ];
    }

    /**
     * @return array<int, array{month: string, revenue: float, cost: float}>
     */
    public function monthlyFinancials(?Carbon $asOf = null): array
    {
        $monthStart = ($asOf ?? now())->startOfMonth();
        $start = $monthStart->copy()->subMonths(11);
        $end = $monthStart->copy()->addMonth();

        $expression = match (DB::connection()->getDriverName()) {
            'mysql', 'mariadb' => "DATE_FORMAT(occurred_at, '%Y-%m')",
            'pgsql' => "TO_CHAR(occurred_at, 'YYYY-MM')",
            'sqlite' => "strftime('%Y-%m', occurred_at)",
            default => throw new \LogicException('The configured database driver does not support monthly dashboard aggregates.'),
        };

        $totals = CallTransaction::query()
            ->where('occurred_at', '>=', $start)
            ->where('occurred_at', '<', $end)
            ->selectRaw("$expression as month, COALESCE(SUM(revenue), 0) as revenue, COALESCE(SUM(cost), 0) as cost")
            ->groupByRaw($expression)
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        return collect(range(0, 11))
            ->map(function (int $offset) use ($start, $totals): array {
                $month = $start->copy()->addMonths($offset);
                $row = $totals->get($month->format('Y-m'));

                return [
                    'month' => $month->format('M Y'),
                    'revenue' => round((float) ($row->revenue ?? 0), 2),
                    'cost' => round((float) ($row->cost ?? 0), 2),
                ];
            })
            ->all();
    }

    /**
     * @param  Builder<Organization>|Builder<Agent>  $query
     * @return array<string, int>
     */
    private function statusCounts(Builder $query): array
    {
        return $query->pluck('total', 'status')
            ->map(static fn ($total): int => (int) $total)
            ->all();
    }
}
