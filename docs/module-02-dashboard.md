# Module 2: Dashboard

## Status

Implemented and verified. Awaiting module approval.

## Goal

Create the super-admin dashboard with organization, agent, call, revenue, cost, profit, and monthly chart metrics.

## Database

The project had no organizations, agents, or call ledger yet. This module created the minimal reusable domain foundation:

- `organizations`: name, active/inactive status, timestamps, soft deletes.
- `agents`: organization relationship, name, active/inactive status, timestamps, soft deletes.
- `call_transactions`: organization, agent, call date, cost, and revenue.
- Dashboard query indexes and a composite foreign key ensure a call ledger row belongs to an agent of the same organization.

Organizations, Agents, and Finance modules should extend these models/tables instead of creating duplicates.

## Backend

- [x] Create a dashboard metrics service.
- [x] Calculate active/inactive organizations.
- [x] Calculate active/inactive agents.
- [x] Calculate calls for the current month.
- [x] Calculate monthly revenue, cost, and profit.
- [x] Build grouped monthly chart data for the last 12 months.
- [x] Add efficient aggregate queries to prevent N+1 queries.
- [x] Add role authorization for all dashboard endpoints/widgets.
- [x] Add `GET /api/admin/dashboard` using the standard API response envelope.

## Frontend

- [x] Replace the Filament starter dashboard with a custom dashboard page.
- [x] Add metric cards.
- [x] Add a monthly revenue-versus-cost chart.
- [x] Use Filament's lazy widget loading placeholders; zero-valued metrics/chart data provide the no-record state.
- [x] Allow Laravel/Filament to report widget/API failures rather than masking them.
- [x] Keep data role-aware.

## Tests

- [x] Verify active organization totals, including soft-deleted exclusion.
- [x] Verify active agent totals, excluding agents whose organization is soft-deleted.
- [x] Verify current-month call totals and previous-month exclusion.
- [x] Verify revenue, cost, and profit calculations.
- [x] Verify 12-month chart grouping and excludes older records.
- [x] Verify role access for Super Admin, Finance, Support, and clients.
- [x] Verify Filament dashboard page renders its metric and chart widgets.

## Completion Report

### Files Created

- `app/Models/Organization.php`
- `app/Models/Agent.php`
- `app/Models/CallTransaction.php`
- `app/Services/DashboardMetricsService.php`
- `app/Http/Controllers/Admin/DashboardController.php`
- `app/Filament/Pages/Dashboard.php`
- `app/Filament/Widgets/DashboardStats.php`
- `app/Filament/Widgets/DashboardChart.php`
- `database/migrations/2026_12_02_000001_create_dashboard_domain_tables.php`
- Factories for organizations, agents, and call transactions.
- `tests/Feature/DashboardMetricsTest.php`
- `DEVELOPMENT_STANDARDS.md` (repository-wide API, authorization, schema, and testing rules)

### Files Modified

- `app/Providers/Filament/AdminPanelProvider.php`
- `routes/api.php`
- `tests/Feature/DashboardTest.php`
- `COMPLETION_CHECKLIST.md`
- `README.md` (link to development standards)

### API Endpoint

- `GET /api/admin/dashboard` — `auth:admin` and staff-role protected; returns metrics in the standard `{ message, data, error }` shape.

### React Pages

- None. The staff dashboard is rendered in the existing Filament admin panel.

### Tests and Verification

- Clean test migrations: passed.
- Dashboard metrics/page tests: 13 passed, 31 assertions.
- Full Laravel suite: 59 passed, 169 assertions.
- Pint formatting check: passed.
- All migrations ran successfully from a clean test database.

### Known Limitations

- Demo business records will be added in Module 9, so the real database may show zero metrics until business data exists.
- Call transaction financial data is the authoritative dashboard source; the Finance module should reuse and extend it.
- The dashboard assumes one platform-wide currency and displays raw monetary values without a symbol. Currency configuration must be decided with package/payment design; do not mix currencies in the ledger.
- No separate approved database schema document exists; the minimal dashboard schema is documented here as the baseline for subsequent modules.

### Suggested Next Development Task

Module 3: Organizations, after this module is approved.

## Reuse in Later Modules

- Organizations and Agents modules should extend these models and migrations.
- Finance should treat `call_transactions` as the authoritative per-call ledger.
- Dashboard authorization relies on the existing `view-dashboard` permission.

