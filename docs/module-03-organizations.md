# Module 3: Organizations

## Status

Not started.

## Goal

Implement organization CRUD, filtering, bulk actions, CSV export, and organization detail pages.

## Database

- [ ] Create the organizations table.
- [ ] Add status, feature, owner/contact, and soft-delete fields.
- [ ] Add indexes for status, name/email, created date, and feature fields.
- [ ] Define organization relationships with users, agents, wallet, and transactions.

## Backend

- [ ] Create the Organization model and factory.
- [ ] Add create/update Form Requests.
- [ ] Create organization service methods for status changes and deletion.
- [ ] Add server-side pagination and search.
- [ ] Add status, date-range, and SMS/call-transfer/caller-memory filters.
- [ ] Add create, edit, activate, deactivate, soft delete, and restore actions.
- [ ] Add validated bulk actions.
- [ ] Add streaming CSV export.
- [ ] Create the organization detail endpoint/page.
- [ ] Add OrganizationPolicy authorization.

## Frontend

- [ ] Add organization list and detail React pages.
- [ ] Add reusable filter and bulk-action components.
- [ ] Add create/edit forms.
- [ ] Add loading, validation, error, empty, and confirmation states.

## Tests

- [ ] Verify list filtering and pagination.
- [ ] Verify create/edit validation.
- [ ] Verify activate/deactivate and soft delete.
- [ ] Verify bulk actions.
- [ ] Verify CSV export.
- [ ] Verify role permissions.

