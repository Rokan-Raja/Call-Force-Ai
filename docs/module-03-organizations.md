# Module 3: Organizations

## Status

Implemented and verified; pending user approval.

## Goal

Provide staff with organization management, filtered server-side listing, bulk status/deletion workflows, a streamed CSV export, and an organization detail view.

## Design Decisions

- Staff management uses Filament, following [DEVELOPMENT_STANDARDS.md](../DEVELOPMENT_STANDARDS.md); no client-facing React pages are part of this module.
- Module 2 already created the `organizations` table. Its applied migration is unchanged; this module adds the feature/contact fields and indexes in a new migration.
- Contact ownership is represented by optional name, email, and phone fields. No `owner_user_id` is added because the current requirements do not define organization membership or client-user ownership.
- Each newly created organization receives a zero-balance wallet. Existing organizations are backfilled during the migration.
- Wallet transactions are a minimal read-only ledger structure for the organization detail view. Funding, payment processing, currency configuration, and ledger mutation belong to Module 6.
- Finance can view organization data and export it; Support and Super Admin can create, edit, change status, soft-delete, and restore organizations.
- Write validation is provided by Filament form schemas. There are no standalone organization HTTP/API write endpoints in this staff-only module, so Form Requests and API response envelopes are not applicable.

## Database

- [x] Extend organizations with contact details, feature flags, and filter indexes.
- [x] Add one wallet per organization with a fixed-precision balance.
- [x] Add wallet transactions with a fixed-precision amount/balance snapshot and organization-safe foreign keys.
- [x] Backfill a zero-balance wallet for existing organizations.
- [x] Add explicit Eloquent casts and organization/wallet/transaction relationships.
- [x] Add factories for organization, wallet, and wallet transaction test data.

## Backend and Authorization

- [x] Add organization status enum and centralized organization service.
- [x] Validate name, contact email, phone, status, and feature fields in the Filament form.
- [x] Apply server-side policy checks to resource routes and service mutations.
- [x] Grant Finance read-only access; grant Support and Super Admin management access.
- [x] Provide status, inclusive date-range, and SMS/call-transfer/caller-memory filters.
- [x] Use Filament server-side pagination, sorting, and search.
- [x] Support create, edit, activate, deactivate, soft-delete, restore, and bulk actions.
- [x] Wrap organization/wallet creation and bulk mutations in database transactions.
- [x] Export the current filtered/sorted result set as a streamed CSV without loading all rows into memory.
- [x] Neutralize spreadsheet formula prefixes in user-controlled CSV text values.
- [x] Show organization features, contacts, agents, wallet balance, and the 10 most recent wallet transactions on the detail page.

## Admin UI

- [x] Add searchable, sortable organization table with status, feature, agent-count, wallet-balance, and creation-date columns.
- [x] Add create/edit forms and status-change actions.
- [x] Add soft-delete/restore filters and bulk actions.
- [x] Add organization detail page and read-only Agents relation manager.
- [x] Use Filament's built-in loading, validation, confirmation, and empty-state behavior.

## Tests and Verification

- [x] Verify role access and management restrictions.
- [x] Verify organization creation, wallet initialization, and update behavior.
- [x] Verify form validation.
- [x] Verify status, feature, date filters, and server-side pagination.
- [x] Verify bulk status changes, soft deletion, and restoration.
- [x] Verify filtered CSV output, agent counts, wallet balance, and formula neutralization.
- [x] Verify organization detail and related-agent/transaction display.
- [x] Execute a clean ephemeral SQLite migration with `php artisan migrate:fresh --force`.
- [x] Exercise migrations in the clean SQLite `RefreshDatabase` test runs.
- [x] Full test suite: 68 passed, 224 assertions.
- [x] Targeted Pint check passed for the new/changed organization PHP files.
- [x] Repository-wide Pint check was run; it reports pre-existing formatting violations in unrelated files and untouched lines of `AppServiceProvider`.
- [x] Frontend build/lint: not applicable; no frontend files changed.

## Completion Report

### Files created

- `app/Enums/OrganizationStatus.php`
- `app/Filament/Resources/Organizations/OrganizationResource.php`
- `app/Filament/Resources/Organizations/Pages/CreateOrganization.php`
- `app/Filament/Resources/Organizations/Pages/EditOrganization.php`
- `app/Filament/Resources/Organizations/Pages/ListOrganizations.php`
- `app/Filament/Resources/Organizations/Pages/ViewOrganization.php`
- `app/Filament/Resources/Organizations/RelationManagers/AgentsRelationManager.php`
- `app/Models/Wallet.php`
- `app/Models/WalletTransaction.php`
- `app/Policies/OrganizationPolicy.php`
- `app/Services/OrganizationService.php`
- `database/factories/WalletFactory.php`
- `database/factories/WalletTransactionFactory.php`
- `database/migrations/2026_12_02_000002_extend_organizations_and_create_wallets.php`
- `tests/Feature/OrganizationModuleTest.php`

### Files modified

- `app/Models/Organization.php`
- `app/Providers/AppServiceProvider.php`
- `database/factories/OrganizationFactory.php`
- `COMPLETION_CHECKLIST.md`
- `docs/module-03-organizations.md`

### Database changes

Adds optional contact fields, feature flags, and indexes to organizations; adds wallets and wallet transactions. Existing organizations receive zero-balance wallets. The applied Module 2 migration is unchanged.

### API and UI

- Standalone API endpoints: none. This is a staff Filament module and uses authenticated Filament resource routes.
- Admin routes: organization list, create, view, and edit pages under `/admin/organizations`.
- React pages: none; not applicable to staff UI under the documented architecture.

### Business behavior

Centralized service handles authorized creation, update, status changes, transactional bulk soft-deletion/restoration, and filtered streamed CSV export. Finance has read/export access; Support and Super Admin have management access.

### Known limitations

- Wallet funding, payments, currency selection, and wallet transaction writes are deferred to Module 6.
- Contact information is not linked to a client user until organization membership/ownership is defined.
- No standalone JSON CRUD API is exposed for organizations.

### Suggested next module

Module 4: Agents. Do not start it until Module 3 is approved.
