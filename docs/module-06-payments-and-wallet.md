# Module 6: Payments and Wallet

## Status

Not started.

## Goal

Implement Stripe test checkout and idempotent wallet crediting.

## Existing Dependencies

- Module 3 already created `wallets` and `wallet_transactions`; extend these only if the checkout workflow requires additional fields.
- Module 5 created `packages` and `package_purchases`. Reuse the purchase amount/credit snapshots, status, and gateway reference fields; do not create a duplicate purchase table.
- Store provider webhook event IDs in a payment-event record with a unique provider/event-ID constraint. A purchase reference alone is not a substitute for event idempotency.

## Database

- [ ] Add payment-event records and any checkout metadata required by the existing package purchase rows.
- [ ] Store Stripe Checkout session/payment references on the package purchase record.
- [ ] Store gateway event IDs in a separate event record.
- [ ] Encrypt gateway keys through Laravel encrypted configuration or equivalent.
- [ ] Add a unique constraint for provider/event IDs.

## Backend

- [ ] Create payment and wallet services.
- [ ] Add package checkout endpoint.
- [ ] Verify Stripe webhook signatures.
- [ ] Process completed checkout events in a database transaction.
- [ ] Check event idempotency before crediting.
- [ ] Never return full gateway secrets.
- [ ] Add payment policies and role authorization.

## Frontend

- [ ] Add package purchase flow.
- [ ] Add payment success/cancel states.
- [ ] Add wallet balance and transaction history.
- [ ] Add loading and error states.

## Tests

- [ ] Verify a package creates a checkout session.
- [ ] Verify a webhook credits the wallet once.
- [ ] Verify duplicate webhook delivery credits no additional funds.
- [ ] Verify invalid signatures are rejected.
- [ ] Verify role authorization.

