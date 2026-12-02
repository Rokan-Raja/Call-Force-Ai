# Module 5: Packages

## Status

Implemented and verified; pending user approval.

## Goal

Provide staff with credit-package management and a read-only, filtered purchase history.

## Design Decisions

- Staff workflows use Filament; no React pages or standalone JSON CRUD endpoints are needed.
- Package definitions include a required name, optional description, price, credit amount, and active/inactive status.
- Price and credit amounts use `DECIMAL(14,2)`, matching the existing wallet precision. The application currently assumes one currency because wallets do not store a currency.
- Packages are soft-deleted, and package purchases restrict hard deletion. Purchases snapshot the amount and credits at purchase time so edits to a package cannot rewrite history.
- All staff can view the package catalog. Finance and Super Admin can manage packages through the existing `manage-packages` permission. Purchase history is restricted to Finance and Super Admin using `view-finance`.
- Filament form schemas provide server-side validation because package writes are staff-only Filament actions. Purchase records are read-only in this module; Module 6 owns checkout creation, payment status transitions, webhook verification, and wallet credits.
- `gateway` and `gateway_reference` provide the initial checkout-reference fields. Module 6 must add provider event-id storage with a unique constraint for webhook idempotency; it must not create another purchase table.

## Database

- [x] Create `packages` with unique name, optional description, fixed-precision price/credits, active/inactive status, timestamps, and soft deletion.
- [x] Create `package_purchases` with organization/package references, immutable amount/credit snapshots, status, gateway reference, purchase time, and timestamps.
- [x] Restrict hard deletion of referenced organizations/packages.
- [x] Add indexes for package status, purchase status/date, organization/date, and package/date; uniquely constrain non-null gateway references per gateway.
- [x] Add explicit enum casts, relationships, and factories.
- [x] Keep `package_purchases` as the purchase-history source for the Module 6 Stripe workflow.

## Backend and Authorization

- [x] Add package create/update/status and bulk soft-delete/restore workflows in `PackageService`.
- [x] Validate required unique names, positive two-decimal prices and credits, and supported status values in Filament forms.
- [x] Add package policy checks and reuse the existing `manage-packages` permission.
- [x] Allow all staff to view packages; allow Finance and Super Admin to manage them.
- [x] Restrict purchase-history access to Finance and Super Admin.
- [x] Keep purchase rows read-only; snapshot values and purchase creation/status changes are owned by Module 6.

## Admin UI

- [x] Add paginated package list with name search, status filter, price, credits, and purchase count.
- [x] Add create/edit forms, activate/deactivate actions, and soft-delete/restore actions, including bulk actions.
- [x] Add read-only purchase history with organization, package, status, date, and gateway-reference filters/search.
- [x] Eager-load organization and package references to avoid N+1 queries.
- [x] Use Filament's built-in loading, validation, confirmation, and empty states.

## Tests and Verification

- [x] Verify staff visibility and least-privilege package/purchase-history permissions.
- [x] Verify package form validation and successful creation.
- [x] Verify package updates, status changes, and soft-delete/restore workflows.
- [x] Verify purchase history filtering and server-side pagination.
- [x] Verify purchase snapshots and historical package relationships survive later edits and soft deletion.
- [x] Run a clean in-memory SQLite migration and the complete feature test suite.
- [x] Apply the new migration to the configured database and verify it is recorded as ran.
- [x] Run targeted Pint and `git diff --check`.
- [x] Frontend build/type check not applicable; no React files changed.

## Completion Report

### Files created

- `app/Enums/PackageStatus.php`
- `app/Enums/PackagePurchaseStatus.php`
- `app/Filament/Resources/Packages/PackageResource.php`
- `app/Filament/Resources/Packages/Pages/CreatePackage.php`
- `app/Filament/Resources/Packages/Pages/EditPackage.php`
- `app/Filament/Resources/Packages/Pages/ListPackages.php`
- `app/Filament/Resources/PackagePurchases/PackagePurchaseResource.php`
- `app/Filament/Resources/PackagePurchases/Pages/ListPackagePurchases.php`
- `app/Models/Package.php`
- `app/Models/PackagePurchase.php`
- `app/Policies/PackagePolicy.php`
- `app/Policies/PackagePurchasePolicy.php`
- `app/Services/PackageService.php`
- `database/factories/PackageFactory.php`
- `database/factories/PackagePurchaseFactory.php`
- `database/migrations/2026_12_02_000004_create_packages_and_package_purchases.php`
- `tests/Feature/PackageModuleTest.php`

### Files modified

- `app/Models/Organization.php`
- `COMPLETION_CHECKLIST.md`
- `README.md`
- `docs/module-05-packages.md`
- `docs/module-06-payments-and-wallet.md`

### Database changes

Adds `packages` and `package_purchases`. Package values use two-decimal fixed precision, and purchase rows preserve the purchased amount/credit snapshots. No wallets, payment-event processing, checkout integration, or webhook logic is changed in this module.

### API and UI

- API endpoints: none; staff writes and history use authenticated Filament resource routes.
- Admin routes: package management under `/admin/packages`; read-only history under `/admin/package-purchases`.
- React pages: none; these are staff/admin workflows.

### Business behavior

Finance and Super Admin can manage package definitions; all staff can view the catalog. Only Finance and Super Admin can view purchase history. Purchases preserve package price/credit snapshots and cannot be edited or deleted from the admin UI.

### Verification

- `php artisan test`: 86 passed, 344 assertions.
- `php artisan migrate:fresh --force --database=sqlite` with `DB_DATABASE=:memory:`: all migrations passed.
- Configured database: the Module 5 migration was applied and `php artisan migrate:status` reports it as ran.
- Targeted `vendor/bin/pint --test` and `git diff --check`: passed.
- Frontend build/type check: not run; this Filament-only module changed no frontend code.

### Known limitations

- No purchases are created until Module 6 implements Stripe Checkout.
- Single-currency behavior follows the existing wallet model; currency configuration is not part of this module.
- Seeded demo packages/purchases remain deferred to Module 9.

### Suggested next module

Module 6: Payments and Wallet. Do not start it until Module 5 is approved.
