# Module 2: Dashboard

## Status

Not started.

## Goal

Create the super-admin dashboard with organization, agent, call, revenue, cost, profit, and monthly chart metrics.

## Database

- Use existing organization, agent, and transaction/call models once created.
- Add indexes for status, organization, agent, and transaction date fields.
- Define one authoritative ledger source for call revenue and cost.

## Backend

- [ ] Create a dashboard metrics service.
- [ ] Calculate active/inactive organizations.
- [ ] Calculate active/inactive agents.
- [ ] Calculate calls for the current month.
- [ ] Calculate monthly revenue, cost, and profit.
- [ ] Build grouped monthly chart data.
- [ ] Add efficient aggregate queries to prevent N+1 queries.
- [ ] Add role authorization for all dashboard endpoints/widgets.

## Frontend

- [ ] Replace the Filament starter dashboard or create a custom page.
- [ ] Add metric cards.
- [ ] Add a monthly revenue-versus-cost chart.
- [ ] Add loading, error, and empty states.
- [ ] Keep data role-aware.

## Tests

- [ ] Verify active organization totals.
- [ ] Verify active agent totals.
- [ ] Verify current-month call totals.
- [ ] Verify revenue, cost, and profit calculations.
- [ ] Verify unauthorized access is denied.

## Known Dependencies

- Organizations module
- Agents module
- Finance ledger or call transactions
- Role permissions

