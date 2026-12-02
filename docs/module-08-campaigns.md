# Module 8: Campaigns

## Status

Not started.

## Goal

Implement outbound campaign uploads, queued dialing, live status, controls, and reporting.

## Database

- [ ] Create campaigns.
- [ ] Create campaign contacts.
- [ ] Store custom CSV columns as a JSON payload.
- [ ] Add status, attempts, duration, and timestamps.
- [ ] Add unique or conditional constraints to prevent duplicate active numbers.
- [ ] Add indexes for campaign, status, organization, and phone.

## Backend

- [ ] Create campaign and contact Form Requests.
- [ ] Parse CSV/Excel contacts.
- [ ] Validate E.164 numbers.
- [ ] De-duplicate contacts and enforce list-size limits.
- [ ] Block numbers used in active organization campaigns.
- [ ] Allow only one active campaign per agent.
- [ ] Create queued dial jobs.
- [ ] Enforce per-organization concurrency limits.
- [ ] Implement pause, resume, stop, and cancel behavior.
- [ ] Implement fake random dial outcomes.
- [ ] Add live progress endpoints.
- [ ] Generate campaign CSV/Excel reports.
- [ ] Add CampaignPolicy authorization.

## Frontend

- [ ] Add campaign list and detail pages.
- [ ] Add upload and contact-preview UI.
- [ ] Add live progress counts and contact status.
- [ ] Add pause, resume, and stop actions.
- [ ] Add loading, error, validation, and empty states.

## Tests

- [ ] Verify E.164 validation and de-duplication.
- [ ] Verify list-size limits.
- [ ] Verify one-active-campaign-per-agent.
- [ ] Verify number conflicts.
- [ ] Verify pause/stop behavior.
- [ ] Verify queued dial status transitions.
- [ ] Verify report export.

