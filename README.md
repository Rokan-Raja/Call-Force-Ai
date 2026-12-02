# Call Force AI

Call Force AI is a single Laravel application with a Filament admin panel and a React client portal powered by Inertia.

See [DEVELOPMENT_STANDARDS.md](DEVELOPMENT_STANDARDS.md) for the repository's API contract and module workflow, and [docs/architecture-rules.md](docs/architecture-rules.md) for the architecture and API versioning rules.

## Requirements

- PHP 8.4 (Laravel supports PHP 8.2+)
- Composer
- Node.js and npm
- MySQL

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

   The client portal is available at `/app` (the root URL redirects there), with client sign-in at `/login`. The Filament admin panel is at `/admin`.

## Admin access

Newly registered users receive the `client` role.

Run the database seeder to create demo staff accounts:

```sh
php artisan db:seed
```

The demo password for all seeded accounts is `password`:

| Role | Email |
| --- | --- |
| Super Admin | `superadmin@example.com` |
| Finance | `finance@example.com` |
| Support | `support@example.com` |

Admin sessions use the `admin` guard and Filament only permits `super_admin`, `finance`, and `support` users. Client portal routes use the `web` guard and require the `client` role.

Both client and admin JSON APIs use the standard response envelope and cookie-based sessions. Client sign-in is available as `POST /api/login` (also supported by JSON requests to `POST /login`); client sign-out is `POST /api/logout`. Admin sign-in is `POST /api/admin/login`; authenticated staff endpoints are `GET /api/admin/me`, `GET /api/admin/dashboard`, and `POST /api/admin/logout`. API authentication is rate-limited where credentials are checked and uses the web session/CSRF middleware. Browser/Inertia form submissions to `/login` keep their redirect-and-validation behavior.

The standard API envelope remains `{ "message": "...", "data": ..., "error": false }` for success and the same shape with `error: true` for errors. The versioned staff dashboard example is `GET /api/v1/admin/dashboard`; existing unversioned API routes remain supported.

## Decisions

- Filament serves staff/admin workflows; the client portal uses Inertia with React and TypeScript.
- Keep the existing `{message, data, error}` API contract for all endpoints, including `/api/v1`.
- Use Inertia for page navigation and server-provided page data. Use the typed Axios client for JSON APIs; do not add a query-cache dependency without an API-driven use case.
- Implement only the approved module at a time; payment processing and other future business modules remain separate.

## Queues

The default queue connection is the database driver. Run a worker when processing queued jobs:

```sh
php artisan queue:work
```

Staff authentication, dashboard, organization management, agent management, and package management are implemented. Payments, finance, and campaigns remain to be built.
