# Module 7: Finance

## Status

Implemented and verified; approved when the user requested the next module.

## Goal

Implement per-call financial ledger records, profit/loss reporting, totals, and CSV exports.

## Database

- [x] Reuse the existing `call_transactions` ledger, which already stores organization, agent, cost, revenue, and `occurred_at`, with organization/date, agent/date, and date indexes.
- [x] Add a stored, database-generated profit value and an index for efficient profit/loss filtering; revenue and cost remain the source of truth.
- [x] Preserve the existing composite organization/agent foreign key and historical records.

## Assumptions

- All call amounts share one configured reporting currency; `call_transactions` currently has no per-row currency field.
- Per-call reports support organization, agent, date-range, and result filters. Organization totals are all-time and support profit, loss, and break-even filters.
- Finance reports are staff-facing Filament pages, consistent with the approved architecture. No duplicate React admin screens or finance API endpoints are needed.

## Backend

- [x] Create finance reporting and streamed CSV export services.
- [x] Add organization, agent, date-range, and result filters to the call ledger.
- [x] Add all-time organization totals with profit/loss/break-even filters and margin percentages.
- [x] Enforce Finance and Super Admin access to every finance page and export.

## Frontend

- [x] Add Filament call-ledger and organization-totals tables.
- [x] Add ledger filters, result indicators, and organization margin indicators.
- [x] Use Filament's table empty state and streamed export response.

## Tests

- [x] Verify generated per-call profit stays in sync with cost and revenue.
- [x] Verify organization totals and zero-revenue margin handling.
- [x] Verify organization, agent, date-range, and profit/loss filters.
- [x] Verify streamed CSV filtering and spreadsheet-formula neutralization.
- [x] Verify Finance/Super Admin access and Support/client denial.

## Verification Results

- [x] Additive migration applied to the configured database.
- [x] Focused Finance tests passed: 6 tests, 36 assertions.
- [x] Full Laravel suite passed after the client-login fix: 77 tests, 397 assertions.
- [x] Targeted Pint and whitespace checks passed.
- [x] Both Filament report routes registered and role access verified.

## Completion Notes

- No React page or API endpoint was added; staff finance reporting follows the approved Filament architecture.
- Call transaction amounts are assumed to share one reporting currency because the existing ledger has no per-row currency field.
- Organization profitability is an all-time summary; date filters apply to the per-call ledger.
- Suggested next module: Module 8, Campaigns (now in progress).

