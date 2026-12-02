# Module 6: Payments and Wallet

## Status

Not started.

## Goal

Implement Stripe test checkout and idempotent wallet crediting.

## Database

- [ ] Create wallets and wallet transactions.
- [ ] Record Stripe or other gateway payment events.
- [ ] Store gateway event IDs and client-secret/check-out references.
- [ ] Encrypt gateway keys through Laravel encrypted configuration or equivalent.
- [ ] Add unique constraints for provider event IDs.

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

