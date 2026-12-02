# Module 4: Agents

## Status

Implemented and verified; pending user approval.

## Goal

Provide staff with agent management, organization assignment, E.164 phone validation, and server-side filtering.

## Design Decisions

- The `agents` table, organization foreign key, soft deletion, and call-transaction relationship already exist from Module 2. This module extends that schema with a new migration; it does not recreate or rewrite the existing table migration.
- Staff management uses Filament, following [DEVELOPMENT_STANDARDS.md](../DEVELOPMENT_STANDARDS.md). No client-facing React pages or standalone JSON CRUD API are required by the approved agent workflow.
- `direction` stores inbound/outbound. `call_type` stores SIP/web and serves as the transport distinction; a second redundant `transport` column is not added.
- `voice` stores a provider-neutral voice identifier. The Filament selector reuses existing voice identifiers and lets staff add identifiers; no provider catalog/integration is assumed.
- `languages` stores locale codes as a JSON list. New entries require at least one valid code.
- Call-transfer configuration consists of an enable flag and an optional E.164 destination, required when enabled and cleared when disabled.
- Finance can view agents; Support and Super Admin can manage them. Existing restrictive call-transaction foreign keys and agent soft deletion preserve call history.
- Filament form validation is used because this module exposes staff Filament actions, not HTTP write endpoints; Form Requests and API response envelopes are not applicable.

## Database

- [x] Extend the existing agents table with phone, voice, languages, direction, call type, and transfer settings.
- [x] Give pre-existing agents safe defaults for direction, call type, and languages while leaving unavailable legacy phone/voice data nullable.
- [x] Add indexes for status/direction/type, organization/direction/type, name, and phone lookups.
- [x] Preserve organization/agent/call-transaction foreign-key constraints and soft-deletion behavior.
- [x] Add Agent status, direction, and call-type enums/casts and update the factory.

## Backend and Authorization

- [x] Add create, update, status, soft-delete, and restore workflows in `AgentService`.
- [x] Validate E.164 phone numbers and conditional E.164 transfer numbers.
- [x] Validate language tags and require an existing, non-deleted organization.
- [x] Add `AgentPolicy` and a read-only `view-agents` permission for Finance.
- [x] Enforce management authorization both in Filament resource actions and service mutations.
- [x] Filter by organization, status, inbound/outbound direction, SIP/web call type, and trashed state.
- [x] Eager-load organization data for the staff list and use server-side pagination.

## Admin UI

- [x] Add Filament agent list, create, and edit pages.
- [x] Add searchable organization assignment and voice identifier selectors.
- [x] Add language-tag and call-transfer controls.
- [x] Add row and bulk status actions plus soft-delete/restore.
- [x] Expand the organization detail Agents relation manager to show phone, direction, and call type.
- [x] Use Filament's built-in loading, validation, confirmation, and empty states.

## Tests and Verification

- [x] Verify staff/client visibility and Finance management denial.
- [x] Verify E.164 phone, language, and transfer-number validation.
- [x] Verify successful Filament agent creation and service create/update behavior.
- [x] Verify organization/status/direction/call-type filtering.
- [x] Verify bulk status changes, soft deletion, and restoration.
- [x] Execute all migrations on a clean ephemeral SQLite database.
- [x] Run the complete test suite: 76 passed, 276 assertions.
- [x] Run targeted Pint and `git diff --check`.
- [x] Apply pending migrations to the configured local database and verify migration status.

## Completion Report

### Files created

- `app/Enums/AgentCallType.php`
- `app/Enums/AgentDirection.php`
- `app/Enums/AgentStatus.php`
- `app/Filament/Resources/Agents/AgentResource.php`
- `app/Filament/Resources/Agents/Pages/CreateAgent.php`
- `app/Filament/Resources/Agents/Pages/EditAgent.php`
- `app/Filament/Resources/Agents/Pages/ListAgents.php`
- `app/Policies/AgentPolicy.php`
- `app/Services/AgentService.php`
- `database/migrations/2026_12_02_000003_extend_agents_for_management.php`
- `tests/Feature/AgentModuleTest.php`

### Files modified

- `app/Filament/Resources/Organizations/RelationManagers/AgentsRelationManager.php`
- `app/Models/Agent.php`
- `app/Providers/AppServiceProvider.php`
- `database/factories/AgentFactory.php`
- `COMPLETION_CHECKLIST.md`
- `docs/module-04-agents.md`

### Database changes

The existing agents table is extended with phone number, provider-neutral voice identifier, language tags, inbound/outbound direction, SIP/web call type, and call-transfer settings. Existing records receive safe direction, call-type, and language defaults; phone/voice remain nullable for legacy data. Existing organization and call-transaction constraints are preserved.

### API and UI

- Standalone API endpoints: none; staff operations use authenticated Filament resource routes.
- Admin routes: agent list, create, and edit under `/admin/agents`.
- React pages: none; the agents are a staff-admin module and use Filament.
- The organization detail page's Agents relation manager now includes phone, direction, and call type.

### Business behavior

`AgentService` authorizes create/update/status and bulk soft-delete/restore workflows. Inbound/outbound and SIP/web filters run server-side. Finance has read-only access; Support and Super Admin can manage agents. Phone and enabled transfer destinations must use E.164 format.

### Verification

- `php artisan test`: 76 passed, 276 assertions.
- Clean ephemeral SQLite `php artisan migrate:fresh --force`: passed.
- Configured local database migrations: applied successfully; all migrations report as ran.
- Targeted `vendor/bin/pint --test` and `git diff --check`: passed.
- Repository-wide Pint retains pre-existing style findings outside this module and in untouched provider lines.

### Known limitations

- No telephony/provider integration is added. Voice is stored as a provider-neutral identifier and can be selected from existing identifiers or added by staff.
- A separate `transport` field is intentionally omitted because SIP/web is represented by `call_type`.
- Bulk demo-agent seeding is deferred to Module 9.

### Suggested next module

Module 5: Packages. Do not start it until Module 4 is approved.
