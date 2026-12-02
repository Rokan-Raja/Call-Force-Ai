# Module 8: Campaigns

## Status

Implemented and verified; approved when the user requested the next module.

## Goal

Implement outbound campaign uploads, queued dialing, live status, controls, and reporting.

## Assumptions

- Campaign creation and controls are for the client that owns the organization; every route derives organization ownership from the authenticated user.
- Accept CSV and XLSX uploads, require a `phone` header, support optional `name` and `context` headers, and retain remaining columns as custom JSON data.
- Limit each upload to 1,000 unique contacts and 5 MB by default. Duplicate numbers in an upload keep the first row; an active campaign conflict rejects creation.
- XLSX phone cells must be formatted as text to preserve the E.164 leading plus sign.
- A campaign is active while queued, running, or paused. Pausing prevents pending contacts from starting; a contact already dialing may finish. Stopping cancels pending contacts and marks an in-flight simulated call cancelled when it finishes.
- Limit each organization to two simultaneous fake calls by default, using shared cache locks with the database cache store.
- Use the existing database queue; a queue worker must be running for campaigns to progress.
- The fake dialer records a randomized result and duration; no real phone calls or external telephony credentials are used.

## Database

- [x] Create campaigns and campaign contacts.
- [x] Store custom uploaded columns as JSON.
- [x] Add statuses, attempts, duration, dial-recovery token, and timestamps.
- [x] Add composite foreign keys, campaign-local phone uniqueness, and campaign/organization/phone/status indexes.

## Backend

- [x] Create campaign creation and contact-preview Form Requests.
- [x] Parse CSV and XLSX contacts.
- [x] Validate E.164 numbers, de-duplicate uploads, and enforce unique-contact and file-size limits.
- [x] Block active organization phone conflicts and concurrent active campaigns per agent.
- [x] Queue contact jobs with shared per-organization cache-lock concurrency slots and recover in-progress contacts after job redelivery.
- [x] Implement pause, resume, stop, and cancellation transitions.
- [x] Implement randomized fake dial outcomes and progress aggregation.
- [x] Add campaign APIs and a streamed CSV report with formula-cell neutralization.
- [x] Authorize campaign ownership with CampaignPolicy.

## Frontend

- [x] Add campaign list, creation, and detail pages in the client portal.
- [x] Add CSV/XLSX upload and contact-preview UI.
- [x] Add polled progress counts and contact status.
- [x] Add pause, resume, stop, and report-download actions.
- [x] Add validation, error, success, and empty states.

## Routes

- Client API: `GET/POST /api/v1/campaigns`, `POST /api/v1/campaigns/contacts/preview`, `GET /api/v1/campaigns/{campaign}`, `POST /api/v1/campaigns/{campaign}/pause|resume|stop`, and `GET /api/v1/campaigns/{campaign}/report`.
- Client pages: `/app/campaigns`, `/app/campaigns/create`, and `/app/campaigns/{campaign}`.

## Tests

- [x] Verify E.164 validation, CSV/XLSX parsing, and de-duplication.
- [x] Verify the unique-contact limit.
- [x] Verify one-active-campaign-per-agent and active phone conflicts.
- [x] Verify client ownership and unassigned-client empty state.
- [x] Verify pause/stop behavior and pending-contact cancellation.
- [x] Verify queued dial outcomes, completion, and in-progress recovery after redelivery.
- [x] Verify streamed report export and spreadsheet-formula neutralization.

## Verification Results

- [x] Campaign tables migration applied to the configured database.
- [x] Focused campaign tests passed: 13 tests, 55 assertions.
- [x] Full Laravel suite passed: 90 tests, 452 assertions.
- [x] TypeScript check and production client build passed.
- [x] Targeted Pint, ESLint, and Prettier checks passed.
- [x] Production SSR build passed.
- [x] Campaign API, client pages, queued fake-dial workflow, and report behavior verified.

## Completion Notes

- Campaign creation and reporting are client-facing; no staff Filament screens are needed for this module.
- Campaign contacts are capped at 1,000 unique rows and uploads at 5 MB by default. Configuration is in `config/campaigns.php`.
- The existing database queue and shared cache store must be running/configured for queued campaign progress and concurrency coordination.
- The fake dialer makes no real calls. A real telephony provider is outside this module's scope.
- Campaign and contact factories/seeders are deferred; demo data belongs to Module 9.
- Suggested next module: Module 9, Demo Data and Performance (now in progress).

