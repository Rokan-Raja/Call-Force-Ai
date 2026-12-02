# Call Force AI Architecture Rules

These rules complement [DEVELOPMENT_STANDARDS.md](../DEVELOPMENT_STANDARDS.md). The pasted architecture specification is the source for the intended structure; where an example conflicts with a working project contract, follow the compatibility decisions below.

## Application Structure

- Use Laravel for backend routes, validation, authorization, persistence, and business workflows. Keep controllers focused on HTTP input and output; put reusable domain workflows in services.
- Keep Filament as the staff/admin UI and Inertia with React and strict TypeScript as the client portal. Do not duplicate staff screens in React or move existing classes solely to match a proposed folder tree.
- Organize React code by feature under `resources/js/pages`, with shared UI in `components/ui`, `components/common`, `components/feedback`, and marketing sections in `components/marketing`. Keep API concerns in `services`, forms in `formctrl`, and shared helpers/types in their matching folders.
- The guest-facing public site (`pages/public`) and auth/onboarding screens (`pages/auth`, `pages/onboarding`) use `layouts/PublicLayout` and a focused onboarding shell; the authenticated portal uses `layouts/AppLayout`. Self-serve signup collects only name/email/password, and the `EnsureOnboarded` middleware forces profile completion before portal and `/api/v1` access.
- Use Inertia page props for portal navigation and server-provided data. Filament remains the staff/admin UI; do not duplicate its server-side tables in React.
- Do not add React Query, a React data-table layer, or placeholder feature folders while the corresponding API-driven use case is absent. Inertia handles portal page data and Filament handles staff tables.
- Use Form Requests for API write validation, policies/Gates or role middleware for authorization, Eloquent models for persistence, and API Resources when a resource needs a stable, explicit representation.
- Keep business modules separate. Implement one approved module at a time and update the root completion log.

## API Rules

- Every JSON API, including versioned endpoints, uses the established envelope:

  ```json
  {
    "message": "",
    "data": {},
    "error": false
  }
  ```

- Errors keep the same keys, set `error` to `true`, and use an appropriate HTTP status. Validation field errors go in `data`; do not expose traces, credentials, or internal exception details.
- Use `App\Support\ApiResponse` for controller responses and the centralized API exception rendering in `bootstrap/app.php` for framework exceptions. The client sign-in page at `/login` submits through `/api/login`; sign-out remains at `/api/logout`; self-serve registration is `POST /api/register` and forced onboarding is `POST /api/onboarding`. Password reset, email verification, and settings screens/routes remain removed. Filament retains staff login.
- New versioned endpoints use the `/api/v1` prefix. Existing unversioned endpoints and their response behavior remain compatible; versioning does not introduce a second envelope.
- Existing session-authenticated APIs use the web session and CSRF middleware. Protect staff endpoints with the admin guard and staff authorization; never treat frontend visibility as authorization.
- Paginate collection endpoints and validate all client-provided filters and writes on the server.

## React and TypeScript

- Use Inertia page props for server-rendered public pages and data. Use the typed Axios client in `resources/js/services/apictrl.ts` for JSON API interactions; the client portal loads its data from `/api/v1` (dashboard, wallet, agents, campaigns).
- Authenticate JSON APIs with Sanctum Bearer tokens: `POST /api/login` and `POST /api/register` return a `token`, the SPA stores it and sends `Authorization: Bearer <token>`, and `POST /api/logout` revokes it. The `token` middleware maps a Bearer token onto the web guard so controllers keep using `$request->authUser()`.
- Type API payloads and keep the `{ message, data, error }` contract explicit. Preserve the HTTP status and server message on failures; do not convert failed requests into successful empty data.
- Use React Hook Form with Zod schemas (via `@hookform/resolvers` standard-schema) for form state and client-side feedback; keep the schema rules aligned with the server Form Request. Server validation remains authoritative; map the `data` field-error object into form errors.
- Keep loading, error, empty, and success states appropriate to the workflow. Do not add a query cache or generic table layer until an actual API-driven use case requires it.

## Verification and Operations

- Add focused feature tests for route response shape, status codes, authentication, and authorization. Keep backend tests in `tests/Feature` and run the TypeScript/build checks for frontend changes.
- Let Laravel's standard exception reporting handle unexpected failures. Do not swallow errors or log secrets, tokens, payment data, or full request bodies.
- Update this document and the README when an architecture decision changes. Record the implemented foundation and its verification in `COMPLETION_CHECKLIST.md`.

## Current Foundation Example

`GET /api/v1/admin/dashboard` is the versioned, staff-authenticated example. It reuses the existing dashboard controller and metrics service, and returns the established response envelope. The existing `GET /api/admin/dashboard` remains available.
