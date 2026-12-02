# Module 9: Demo Data and Performance

## Status

Implemented and verified; pending approval.

## Goal

Create realistic demo data and verify that required pages remain fast.

## Scope decisions

- Use the existing `packages` fields (`name`, `description`, `price`, `credits`, and `status`) for frontend-ready demo tiers; do not add duplicate package-detail columns.
- Provide three active, one-time credit tiers with distinct names and descriptions for the public pricing page and client wallet.
- Keep demo seeding non-destructive and repeatable. Create stable client accounts and organization/agent records, and seed transactions only until the configured minimum total is reached.
- Seed completed/stopped sample campaigns and terminal contacts so demo data does not leave queued campaigns that require a worker.
- Bulk-insert transactions in bounded batches. Demo credentials and fixture data are for local/test environments only.
- Synchronize the three reserved demo package tiers on each run; local edits to these demo tiers are reset and soft-deleted tiers are restored.
- Refuse to run demo seeding outside local/testing environments.

## Delivered

- Added 50 stable demo client/organization pairs, 200 agents, and transactions until the table contains at least 20,000 records.
- Added three active one-time credit tiers using the existing package schema:
  - Starter Credits: 25.00 price / 25.00 credits.
  - Growth Credits: 100.00 price / 110.00 credits.
  - Scale Credits: 250.00 price / 300.00 credits.
- Added 12 sample completed package purchases, wallet credits, and four terminal campaigns with 20 contacts.
- Public landing/pricing pages and the client wallet receive configured currency and render package names, descriptions, prices, and credits.
- Added query-count budgets exercised against seeded data: pricing at most 3 SQL queries, landing at most 5, and wallet at most 10.
- Audited application and framework tables; added indexes for package catalog sorting, campaign agent selection, default Filament list ordering, campaign-contact pagination, wallet-reference lookups, queue polling, and pruning old job records. Tables already served by primary/unique/foreign-key indexes retain those indexes.
- Applied pending migrations 10–13 to the configured MySQL 8.0.46 database and seeded it: 50 demo organizations, 200 agents, 20,000 call transactions, three packages, 12 purchases/credits, and four campaigns with 20 contacts.

## Database

- [x] Audit application and framework tables against query paths; add focused indexes where existing indexes did not cover filters, ordering, pagination, queue polling, and pruning.
- [x] Exercise existing foreign-key constraints and clean migration setup with seeded organizations, agents, purchases, wallets, campaigns, and call transactions.
- [x] Apply pending migrations 10–13 to configured MySQL 8.0.46; migration execution also passes on clean in-memory SQLite.
- [x] Verify actual MySQL index definitions and seeded demo counts.

## Seeders

- [x] Seed at least 50 organizations.
- [x] Seed at least 200 agents.
- [x] Seed at least 20,000 transactions.
- [x] Seed sample packages, purchases, wallets, campaigns, and contacts.
- [x] Seed test staff and client accounts; block non-local/non-testing environments.
- [x] Make repeated seeding safe without truncating tables; package tiers are intentionally synchronized on reruns.

## Performance

- [x] Review package catalog and wallet rendering for N+1 queries; add query-count budgets for the public pricing, landing, and wallet pages.
- [x] Review existing reporting and listing paths; no additional eager-loading or aggregate changes were needed for this module.
- [x] Verify existing organization and campaign server-side pagination with the module feature tests.
- [x] Verify CSV export paths use cursor/chunked iteration rather than loading unbounded result sets.
- [x] Add focused database indexes.
- [x] Run a seeded-data page/query review; enforce maximum query counts of 3/5/10 for pricing/landing/wallet.

## Tests

- [x] Run migrations from a clean in-memory SQLite database through `RefreshDatabase`.
- [x] Run role and workflow feature tests.
- [x] Run seeders twice and verify stable record counts, wallet credits, package tiers, and environment guard.
- [x] Verify public pricing, landing, and client wallet page props with seeded data and configured currency.
- [x] Run full Laravel suite: 103 tests, 628 assertions.
- [x] Run TypeScript check, client/SSR production build, targeted Pint/Prettier, and whitespace checks.

## Known limitations

- Query plans were not measured on a production-sized dataset; the configured MySQL 8.0.46 database contains the requested demo data and the migrated index definitions were verified.
- Demo seeders deliberately reuse `password` for sample accounts and must only be run in local/testing environments.

