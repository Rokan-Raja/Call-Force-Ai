# Call Force AI

Call Force AI is a single Laravel application with a Filament admin panel and a React client portal powered by Inertia.

See [DEVELOPMENT_STANDARDS.md](DEVELOPMENT_STANDARDS.md) for the repository's API contract and module workflow, and [docs/architecture-rules.md](docs/architecture-rules.md) for the architecture and API versioning rules.

## Requirements

- PHP 8.4 (Laravel supports PHP 8.2+)
- Composer
- Node.js and npm
- MySQL

## Quick start

Create a MySQL database named `call_force_ai` first, then run (8 commands):

```sh
composer install
npm install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
npm run build
php artisan serve
```

On macOS/Linux use `cp .env.example .env`. For hot-reload frontend dev, also run `npm run dev` in a second terminal. Set `DB_*` in `.env` before migrating.

## Installation

1. Install PHP and frontend dependencies:

   ```sh
   composer install
   npm install
   ```

2. Create the local environment file and generate an application key:

   ```sh
   copy .env.example .env
   php artisan key:generate
   ```

   On macOS or Linux, use `cp .env.example .env` instead of `copy`.

3. Create a MySQL database named `call_force_ai`, then set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.

4. Run database migrations and build frontend assets:

   ```sh
   php artisan migrate
   npm run build
   ```

5. Start the Laravel server and Vite development server in separate terminals:

   ```sh
   php artisan serve
   npm run dev
   ```

    The public marketing site is at `/` (with `/pricing` and `/about`). Visitors sign up at `/signup` (`POST /api/register`), which collects only name, email and password, then are forced through `/onboarding` (`POST /api/onboarding`) to add organization and profile details before reaching the client portal at `/app`. Clients sign in at `/login` (`POST /api/login`). The Filament admin panel is at `/admin`.

## Admin access

Client accounts are self-serve: anyone can register at `/signup` and finish onboarding. Staff can still assign or re-assign an existing client to an organization from Filament.

Run the database seeder to create demo staff and client accounts, package tiers, organization workspaces, campaigns, and call history:

```sh
php artisan db:seed
```

Run demo seeding only in local or testing environments; the seeder refuses other environments.

The demo password for all seeded accounts is `password`:

| Role | Email |
| --- | --- |
| Super Admin | `superadmin@example.com` |
| Finance | `finance@example.com` |
| Support | `support@example.com` |
| Client | `demo.client01@example.com` … `demo.client50@example.com` (50 clients) |

For all user password is "password".

Each client is onboarded and assigned to its own demo organization (`Demo Organization 01` … `50`), so every client can access the wallet and campaign pages. The seeded pricing catalog includes Starter (25.00 price / 25.00 credits), Growth (100.00 / 110.00), and Scale (250.00 / 300.00); the currency follows `STRIPE_CURRENCY`.

Seeding is repeatable and does not truncate tables. It creates 50 demo organizations and 200 agents, adds call transactions until the table has at least 20,000, and creates sample package purchases and completed/stopped campaigns. Re-seeding synchronizes and reactivates the three reserved demo package tiers. Their descriptions and amounts are displayed by the public pricing page and client wallet.

Admin sessions use the `admin` guard and Filament only permits `super_admin`, `finance`, and `support` users. Client portal routes use the `web` guard and require the `client` role.

Both client and admin JSON APIs use the standard response envelope. Admin JSON APIs use cookie-based sessions; the client portal uses Sanctum Bearer tokens (see Decisions). The client sign-in page at `/login` submits to `POST /api/login`; client sign-out is `POST /api/logout`; self-serve registration is `POST /api/register` and forced onboarding is `POST /api/onboarding`. Admin sign-in is `POST /api/admin/login`; authenticated staff endpoints are `GET /api/admin/me`, `GET /api/admin/dashboard`, and `POST /api/admin/logout`. API authentication is rate-limited where credentials are checked and uses the web session/CSRF middleware. Password-reset, email-verification, and settings routes remain removed.

The standard API envelope remains `{ "message": "...", "data": ..., "error": false }` for success and the same shape with `error: true` for errors. The versioned staff dashboard example is `GET /api/v1/admin/dashboard`; existing unversioned API routes remain supported.

## Decisions

- Filament serves staff/admin workflows; the client portal and public site use Inertia with React and TypeScript.
- Client React pages are feature-organized under `resources/js/pages`; shared API client/response code is under `resources/js/services`.
- Self-serve signup is intentionally minimal (name, email, password); organization and profile details are collected in a forced onboarding step before the portal is reachable.
- Do not add React Query or React table state for staff workflows while Inertia and Filament already serve their respective use cases.
- Keep the existing `{message, data, error}` API contract for all endpoints, including `/api/v1`.
- Use Inertia for page navigation and server-provided page data. Use the typed Axios client for JSON APIs; do not add a query-cache dependency without an API-driven use case.
- Validate every form on the client with Zod schemas (`@hookform/resolvers` standard-schema) and mirror the same rules in server-side Form Requests, which remain authoritative.
- Store sensitive data securely: passwords are hashed, gateway keys are encrypted, and client profile phone numbers are encrypted at rest.
- The client portal authenticates JSON APIs with Laravel Sanctum Bearer tokens (issued on login/register, stored client-side, sent as `Authorization: Bearer`, revoked on logout). Inertia page loads keep using the session; the portal fetches data from `/api/v1` (dashboard, wallet, agents, campaigns) while only the public site uses Inertia web data.
- Implement only the approved module at a time; payment processing and other future business modules remain separate.
- Skipped the optional bonus item (queued monthly finance email); password reset and email verification were removed by design.
- Bonus audit log and admin Google 2FA are implemented (see Security).
- Stripe runs in test/sandbox mode with `STRIPE_SECRET` (`sk_test_...`); the checkout session redirect is verified locally. The Stripe webhook endpoint (`STRIPE_WEBHOOK_SECRET`) is intentionally not configured because this is a local demo, so asynchronous webhook fulfillment is out of scope.

## Security

### Audit log

Privileged and account events are recorded to the `audit_logs` table through `App\Services\AuditLogService` (login/logout, registration, onboarding, and campaign/agent/organization/package changes). Each entry stores the actor, event, optional subject, IP, and user agent. Super administrators can browse the full log in the admin panel under **Security → Audit logs**; other staff roles cannot view it.

### Two-factor authentication (Google Authenticator)

Staff can enable TOTP two-factor authentication from **Security → Two-factor authentication** in the admin panel. Setup shows a QR code (Google Authenticator, Authy, 1Password) plus one-time recovery codes. Once enabled, the admin panel and the admin JSON login require a valid code (or a recovery code) in addition to the password.

- Every user manages two-factor only for their own account; no role can change another user's two-factor.
- Two-factor secrets and recovery codes are encrypted at rest, and enable/disable actions are written to the audit log.

### Admin user management

Super administrators can create and manage admin accounts from **Administration → Admin users**. The list shows only admin-type accounts (super administrator, finance, support) — client accounts are never listed. The role selector only offers admin roles, and the menu and actions are visible to super administrators only.

## Queues

The default queue connection is the database driver. Run a worker when processing queued jobs:

```sh
php artisan queue:work
```

Staff authentication, dashboard, organization management, agent management, package management, payments/wallet, finance reporting, campaigns, the public marketing site, self-serve signup, and forced onboarding are implemented.
