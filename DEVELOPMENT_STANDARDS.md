# Call Force AI Development Standards

These standards apply to every module. Follow existing project conventions and keep changes limited to the approved module. See [architecture rules](docs/architecture-rules.md) for the application structure and versioning conventions.

## 1. Module Workflow

- Implement one module at a time; wait for explicit approval before starting another.
- Read the module plan, requirements, existing code, and current completion log before editing.
- Reuse existing tables, models, services, routes, and UI components. Do not duplicate domain concepts.
- Record schema or behavior assumptions in the module plan before relying on them.
- If an approved schema is unavailable, create only the minimum reusable schema required by the approved module and document it for the next dependent modules.
- Update the module plan and [completion checklist](COMPLETION_CHECKLIST.md) when implementation or verification changes.
- Preserve unrelated and uncommitted user changes.

## 2. Laravel Responsibilities

- Use Form Requests for write-request validation.
- Keep controllers focused on HTTP input/output; put reusable business workflows in services.
- Use Eloquent relationships and policies/Gates or role middleware for authorization.
- Enforce authorization on the server for every protected page, API route, action, and export. UI visibility is not authorization.
- Use transactions for multi-write operations and idempotency keys/unique constraints for retryable external events.
- Use queued jobs for long-running work; do not make a response look successful when a job or operation failed.
- Return explicit errors and let standard exception reporting/logging operate. Do not swallow exceptions or use broad catches as fallbacks.

## 3. API Contract

Successful JSON responses use:

```json
{
  "message": "",
  "data": {},
  "error": false
}
```

Error responses use the same top-level keys and set `error` to `true`. Use an appropriate HTTP status code. Validation responses put the field-to-errors object in `data`, for example:

```json
{
  "message": "The given data was invalid.",
  "data": {
    "email": ["The email field must be a valid email address."]
  },
  "error": true
}
```

- Keep successful `data` typed to the endpoint's documented shape; use `null` when an error has no structured details.
- All API versions keep this same envelope. New versioned routes use `/api/v1`; preserve existing unversioned paths and response behavior.
- Never return exception traces, secrets, or internal implementation details to clients.
- Add feature tests for response shape, status codes, validation, authentication, and authorization.
- Client and admin API login success return the authenticated user profile under `data`; invalid credentials return HTTP 401 with `data: null` and a generic message.
- Session-based API authentication uses cookie sessions. Keep login rate-limited, CSRF protected, and regenerate the session after authentication.
- Preserve the Inertia form contract for browser submissions; return the JSON envelope for API routes and requests that explicitly accept JSON.

## 4. Database and Eloquent

- Review the agreed schema and existing migrations before creating tables.
- Add only required columns and tables; use foreign keys, unique constraints, indexes, and delete behavior that preserve domain integrity.
- Add migrations for schema changes; do not edit migrations that may already have run outside local development.
- Preserve financial/audit history. Prefer soft deletion or restricted deletion where hard deletion would erase referenced business records.
- Store monetary amounts using fixed precision (`DECIMAL`) or integer minor units, never floating-point database columns. Keep one authoritative ledger and document currency assumptions; do not aggregate mixed currencies without conversion.
- Store dates consistently, query date ranges with inclusive start/exclusive end boundaries, and use the configured application timezone consistently.
- Define relationships, casts, guarded/fillable fields, and soft-delete behavior explicitly.
- Factories must create valid related records and seeders should be repeatable unless clearly documented otherwise.

## 5. Query and Performance

- Paginate user-facing lists on the server.
- Eager-load relationships used by a response or page; avoid N+1 queries.
- Perform counts, sums, and grouping in SQL instead of loading large record sets into PHP.
- Add indexes to support actual filters, joins, and time-range queries; verify index column order against query predicates.
- Stream large CSV/report exports instead of loading the whole export into memory.
- Keep background and dashboard queries bounded and select only the data they need.

## 6. React, TypeScript, and Filament

- Use Filament for staff/admin interfaces and the existing Inertia React/TypeScript stack for client-facing pages unless the module plan says otherwise.
- Keep TypeScript types aligned with backend response contracts; avoid `any` and unchecked payload assumptions.
- Include loading, validation, error, empty, and success states appropriate to the workflow.
- Make controls keyboard-accessible and provide labels for form fields and actions.
- Keep display formatting separate from stored values; never hardcode fake production responses.
- Use the framework's built-in loading and error behavior when it provides a clear, accessible experience.

## 7. Security and Privacy

- Treat all client input as untrusted and validate it server-side.
- Protect secrets with environment configuration or encryption; never commit real credentials or expose them in responses/logs.
- Restrict admin functionality by the least-privilege role required.
- Verify webhook signatures and deduplicate provider events before side effects.
- Avoid logging passwords, tokens, payment data, personal contact data, or full request bodies.
- Use fake demo identities and credentials only; document them as development-only.

## 8. Testing and Verification

- Add focused tests for new behavior, important boundaries, and failure cases.
- Include authorization tests for every role that can or cannot perform the operation.
- Test money arithmetic, date boundaries, duplicate events, state transitions, and relationship integrity where relevant.
- Run clean migrations and the smallest relevant test set; run the full suite before module completion.
- Run Pint for PHP changes and the relevant frontend lint/build/type check for TypeScript changes.
- Report commands and actual results. Do not mark a check complete when it was blocked or skipped.

## 9. Completion Report

For each module, document:

- Files created and modified.
- Database and API changes.
- UI and business behavior.
- Tests and verification results.
- Known limitations and deferred decisions.
- The next suggested module, without starting it before approval.
