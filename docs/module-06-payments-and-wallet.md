# Module 6: Payments and Wallet

## Status

Implemented and verified; approved to proceed to Module 7.

## Goal

Implement Stripe Checkout and idempotent wallet crediting. Each client can own one organization, and staff can assign existing client accounts to unassigned organizations. Browser registration was removed by the approved frontend cleanup; clients must be provisioned outside the browser flow.

## Existing Dependencies

- Module 3 already created `wallets` and `wallet_transactions`; reuse them without adding a duplicate balance ledger.
- Module 5 created `packages` and `package_purchases`. Reuse the purchase amount/credit snapshots, status, and gateway reference fields; do not create a duplicate purchase table.
- Store provider webhook event IDs in a payment-event record with a unique provider/event-ID constraint. A purchase reference alone is not a substitute for event idempotency.
- Legacy client accounts remain unassigned until staff explicitly assigns them; never infer ownership from names or contact emails.
- Payments currently support USD only. The currency is snapshotted with each purchase, and no currency value is supplied by the client.
- Stripe credentials are supplied through environment configuration and are never stored in application tables or returned to the browser. Use a protected deployment secret store and never commit real credentials.

## Database

- [x] Add a nullable unique owner user reference to organizations for one-to-one client ownership.
- [x] Add payment-event records with a unique provider/event-ID constraint.
- [x] Reuse `package_purchases.gateway_reference` for the Stripe Checkout session ID.
- [x] Keep gateway keys in environment configuration; no key is persisted in application tables.

## Backend

- [x] Add one-to-one organization ownership and validated staff assignment for existing client accounts.
- [x] Add an authenticated, throttled package checkout endpoint at `POST /api/v1/payments/checkout`.
- [x] Derive organization ownership from the signed-in client; ignore client-supplied organization identifiers.
- [x] Snapshot package price/credits into the existing purchase row before creating a Stripe Checkout session.
- [x] Verify Stripe webhook signatures at `POST /api/webhooks/stripe`, outside web CSRF middleware.
- [x] Process paid, failed, and expired Checkout sessions transactionally.
- [x] Lock purchase and wallet rows while crediting; deduplicate provider event IDs and completed purchases.
- [x] Check session ID, purchase metadata, currency, mode, amount, and paid status before crediting.
- [x] Restrict purchase/wallet access to the owning client and finance staff.
- [x] Retain cookie-based client API login/logout; the client login page uses the API, while registration and settings routes remain removed.

## Frontend

- [x] Add a client sign-in page that submits to the standard API login endpoint.
- [x] Add a client wallet page with available packages, purchase history, balance, and wallet transactions.
- [x] Add Stripe Checkout redirect and success/cancel/pending messaging.
- [x] Add loading, API error, unavailable-workspace, and empty states.

## Tests

- [x] Verify workspace creation/assignment, checkout snapshots, authorization, webhook signature checks, event idempotency, exact one-time credit, and client wallet rendering.
- [x] Run clean in-memory SQLite migrations and the configured database migrations.
- [x] Run focused and full feature tests, targeted formatting, and frontend type/build checks.

## Verification Results

- [x] Configured database migrations applied and verified.
- [x] Focused payment and wallet tests passed: 8 tests, 53 assertions.
- [x] Full Laravel suite passed after frontend cleanup: 71 tests, 342 assertions.
- [x] Production client and SSR builds, plus TypeScript check, passed.
- [x] Pint and Prettier checks passed.
- [x] API route list confirmed checkout and signed webhook endpoints.

## API Contract

All JSON responses use `{ "message": "...", "data": ..., "error": true|false }`. Validation errors are returned in `data` as field-to-message arrays. Checkout returns only the Stripe session ID and redirect URL; gateway secrets are never exposed.

## Deployment

Set `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, and `STRIPE_CURRENCY` using protected environment variables or the deployment platform's secret manager. Configure Stripe to deliver Checkout session completion, asynchronous payment success/failure, and expiration events to `/api/webhooks/stripe`. Use Stripe test-mode keys for local verification.

## Frontend Architecture

The client login, dashboard, and wallet live in `resources/js/features`; API transport, endpoint names, and response types live in `resources/js/services`. Shared form, feedback, and common UI helpers are kept separate from feature pages. Filament remains responsible for all staff/admin interfaces, so React `dataholder`, `ctrlpanel`, and data-table layers are intentionally not added.

The client login page at `/login` authenticates through `POST /api/login`, and sign-out uses `POST /api/logout`. Browser registration and settings remain unavailable; client accounts must be provisioned outside that flow.

