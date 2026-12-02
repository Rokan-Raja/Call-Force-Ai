# Call Force AI

Call Force AI is a single Laravel application with a Filament admin panel and a React client portal powered by Inertia.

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

## Queues

The default queue connection is the database driver. Run a worker when processing queued jobs:

```sh
php artisan queue:work
```

The dashboard and admin panel are starter layouts only; business modules have not been implemented.
