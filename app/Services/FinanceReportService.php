<?php

namespace App\Services;

use App\Models\CallTransaction;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceReportService
{
    public function callLedgerQuery(): Builder
    {
        Gate::authorize('view-finance');

        return CallTransaction::query()
            ->select('call_transactions.*')
            ->with(['organization', 'agent'])
            ->orderByDesc('occurred_at');
    }

    public function organizationTotalsQuery(): Builder
    {
        Gate::authorize('view-finance');

        $totals = CallTransaction::query()
            ->select('organization_id')
            ->selectRaw('SUM(revenue) as revenue_total')
            ->selectRaw('SUM(cost) as cost_total')
            ->selectRaw('SUM(profit) as profit_total')
            ->groupBy('organization_id');

        return Organization::withTrashed()
            ->leftJoinSub($totals, 'finance_totals', 'finance_totals.organization_id', '=', 'organizations.id')
            ->select('organizations.*')
            ->selectRaw('COALESCE(finance_totals.revenue_total, 0) as revenue_total')
            ->selectRaw('COALESCE(finance_totals.cost_total, 0) as cost_total')
            ->selectRaw('COALESCE(finance_totals.profit_total, 0) as profit_total')
            ->selectRaw(
                'CASE WHEN COALESCE(finance_totals.revenue_total, 0) = 0 THEN NULL '.
                'ELSE ROUND((1.0 * finance_totals.profit_total / finance_totals.revenue_total) * 100, 2) END as margin_percent'
            );
    }

    public function exportCallLedger(Builder $query): StreamedResponse
    {
        Gate::authorize('view-finance');

        $transactions = $query
            ->with(['organization', 'agent'])
            ->reorder('call_transactions.id');

        return response()->streamDownload(function () use ($transactions): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                throw new \RuntimeException('Unable to open the finance CSV output stream.');
            }

            try {
                if (fputcsv($stream, [
                    'ID',
                    'Occurred at',
                    'Organization',
                    'Agent',
                    'Revenue',
                    'Cost',
                    'Profit',
                ], ',', '"', '') === false) {
                    throw new \RuntimeException('Unable to write the finance CSV header.');
                }

                $transactions->chunkById(500, function ($chunk) use ($stream): void {
                    foreach ($chunk as $transaction) {
                        $row = [
                            $transaction->getKey(),
                            $transaction->occurred_at?->toDateTimeString(),
                            $this->safeCsvCell($transaction->organization?->name),
                            $this->safeCsvCell($transaction->agent?->name),
                            $transaction->revenue,
                            $transaction->cost,
                            $transaction->profit,
                        ];

                        if (fputcsv($stream, $row, ',', '"', '') === false) {
                            throw new \RuntimeException('Unable to write a finance CSV row.');
                        }
                    }
                }, 'call_transactions.id', 'id');
            } finally {
                fclose($stream);
            }
        }, 'finance-call-ledger-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function safeCsvCell(?string $value): ?string
    {
        if ($value !== null && preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
