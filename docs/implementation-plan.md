# Call Force AI Implementation Plan

## Scope and Delivery Rule

This project will be delivered one module at a time. The implementation for a module begins only after the previous module is completed and approved.

Recommended first module:

**Module 1 - Admin Login and Roles**

The other must-have modules are:

1. Admin login and roles
2. Dashboard
3. Organizations
4. Agents
5. Packages
6. Payments and wallet
7. Finance
8. Campaigns
9. Demo data and performance

Bonus items are separate optional modules:

- Audit log
- Admin 2FA
- Monthly finance email

## Architecture Review

- Laravel 12 application using Inertia and React.
- Filament 3 is configured at `/admin` with a separate `admin` session guard.
- React and TypeScript are configured for the client portal.
- Tailwind CSS and shadcn/ui components are available.
- The project is intended for MySQL.
- A `users.role` column currently distinguishes `client` and `admin`.
- Admin access currently requires the `admin` role, but roles and permissions are not yet fully modeled.
- No business-domain migrations or models exist yet.
- The test suite uses SQLite in-memory configuration; MySQL-specific validation should be kept in integration tests or documented as environment validation.

## Module Sequence

### Module 1: Admin Login and Roles

- Replace the single `admin` role check with `super_admin`, `finance`, and `support` roles.
- Enforce permissions on Filament pages/resources and API endpoints.
- Add role and permission seed data.
- Update login, access middleware/policies, and test coverage.
- Keep client users restricted to the Inertia client portal.

### Module 2: Dashboard

- Create organization, agent, call, revenue, cost, and profit metrics.
- Add indexed transaction and call aggregates.
- Build the Filament dashboard and monthly chart.
- Cover metric calculations with tests.

### Module 3: Organizations

- Create organizations and organization-user relationships.
- Add status and feature fields.
- Add server-side search, filters, pagination, soft deletion, bulk actions, and CSV export.
- Build the organization detail page.

### Module 4: Agents

- Create agents and organization relationships.
- Add voice, language, call-transfer, phone, transport, and call-type fields.
- Add server-side filtering and validated create/edit actions.

### Module 5: Packages

- Create package and purchase models.
- Implement package CRUD and purchase history.
- Enforce package status and credit values.

### Module 6: Payments and Wallet

- Reuse existing wallet, wallet transaction, package, and package purchase tables.
- Add one-client-to-one-organization ownership and staff assignment; client accounts are provisioned outside the browser flow.
- Integrate Stripe Checkout through protected environment configuration.
- Store provider event IDs under a unique constraint and make wallet crediting transactional/idempotent.
- Verify webhook signatures, session references, price, currency, and paid status.
- Add the client wallet/package purchase experience and staff assignment for existing clients.

### Module 7: Finance

- Create or model per-call ledger records.
- Add finance filters, organization totals, profit/loss views, and CSV export.
- Enforce Finance and Super Admin permissions.

### Module 8: Campaigns

- Create campaigns and campaign contacts.
- Implement CSV/Excel upload validation and de-duplication.
- Queue dial jobs with organization concurrency limits.
- Implement pause, resume, stop, live progress, and reports.
- Block conflicting active campaigns and enforce one active campaign per agent.

### Module 9: Demo Data and Performance

- Add seeders for at least 50 organizations, 200 agents, 20,000 transactions, and sample campaigns.
- Add indexes and query benchmarks.
- Remove N+1 queries and optimize paginated reports.
- Verify the README setup and test login accounts.

## Development Checklist for Every Module

### Architecture and Design

- [ ] Read approved requirements and module scope.
- [ ] Confirm the database schema and relationships.
- [ ] Identify existing code that must be reused.
- [ ] Define API routes and authorization rules.
- [ ] Record assumptions and excluded work.

### Database

- [ ] Create only necessary migrations.
- [ ] Define foreign keys, indexes, defaults, and soft deletes.
- [ ] Update Eloquent models and casts.
- [ ] Define factories and seeders when relevant.
- [ ] Add transactions for critical writes.

### Backend

- [ ] Add Form Request validation.
- [ ] Put domain workflow in Service classes.
- [ ] Keep controllers small and focused.
- [ ] Enforce Policies or permissions in every endpoint.
- [ ] Prevent N+1 queries with eager loading or aggregates.
- [ ] Use queued jobs for long-running work.

### Frontend

- [ ] Implement React pages and reusable components.
- [ ] Integrate real Inertia props and endpoints.
- [ ] Add loading, error, validation, and empty states.
- [ ] Use existing Tailwind and shadcn/ui patterns.
- [ ] Preserve role-based navigation and route access.

### Quality

- [ ] Add or update feature tests.
- [ ] Test unauthorized access.
- [ ] Test success, validation, and critical edge cases.
- [ ] Run the smallest relevant test suite.
- [ ] Run migrations.
- [ ] Verify the complete workflow.
- [ ] Update README or module documentation.

## Completion Checklist

Before module approval, provide:

- [ ] Files created.
- [ ] Files modified.
- [ ] Database changes.
- [ ] API endpoints created.
- [ ] React pages created.
- [ ] Business logic implemented.
- [ ] Tests executed and results.
- [ ] Known limitations.
- [ ] Suggested next development task.

