# Module 4: Agents

## Status

Not started.

## Goal

Implement agent management and filtering across organizations.

## Database

- [ ] Create the agents table.
- [ ] Add organization foreign key with a sensible delete policy.
- [ ] Add name, phone number, voice, languages, status, call type, transport, and call-transfer fields.
- [ ] Add indexes for organization, status, direction, call type, and name/phone.

## Backend

- [ ] Create the Agent model and factory.
- [ ] Add create/update Form Requests.
- [ ] Validate E.164 phone numbers where applicable.
- [ ] Create agent service methods for create/update/status changes.
- [ ] Add organization, status, inbound/outbound, and call-type filters.
- [ ] Add server-side pagination.
- [ ] Add AgentPolicy authorization.

## Frontend

- [ ] Add agent list and create/edit React pages.
- [ ] Add organization and voice selectors.
- [ ] Add language and call-transfer controls.
- [ ] Add loading, validation, error, and empty states.

## Tests

- [ ] Verify required fields and phone validation.
- [ ] Verify organization and status filters.
- [ ] Verify create/edit and status changes.
- [ ] Verify role permissions.

