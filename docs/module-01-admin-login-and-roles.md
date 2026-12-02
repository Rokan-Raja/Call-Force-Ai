# Module 1: Admin Login and Roles

## Status

Implemented and verified. Awaiting module approval.

## Goal

Provide secure admin authentication for three staff roles:

- Super Admin
- Finance
- Support

All authorization must be enforced independently of frontend visibility.

## Existing Foundation

- The Filament admin panel exists at `/admin`.
- Filament uses the `admin` session guard.
- `users.role` currently has a default of `client`.
- `canAccessPanel()` only accepts `admin`.
- Client portal access requires the `client` role.
- No permission package or policy implementation exists yet.

## Required Database Changes

No duplicate user table is needed.

Potential implementation approach:

- Change or migrate `users.role` values from `admin` to one of `super_admin`, `finance`, or `support`.
- Store role as a constrained enum/string at the application level and add an index if role filtering is used.
- Prefer Laravel policies or a small role-permission model if permissions need to grow beyond the three roles.
- Do not add a permissions package unless the final permission matrix cannot be represented clearly with policies.

## Proposed Permission Matrix

| Area | Super Admin | Finance | Support |
| --- | --- | --- | --- |
| Dashboard | Allowed | Allowed | Allowed |
| Organizations | Read/write | Read | Read/write |
| Agents | Read/write | Read | Read/write |
| Packages | Read/write | Read/write | Read |
| Payments | Read/write | Read/write | Read |
| Finance | Read/export | Read/export | Read only |
| Campaigns | Read/write | Read | Read/write |
| Staff roles | Read/write | Denied | Denied |

The final matrix must be confirmed before implementation.

## Backend Work

- [x] Update role constants or an enum.
- [x] Migrate existing `admin` roles safely.
- [x] Update `User::canAccessPanel()`.
- [x] Configure role access middleware.
- [x] Add Gates for the initial admin permission matrix.
- [x] Ensure client users cannot enter `/admin`.
- [x] Ensure admin roles cannot enter `/app`.
- [x] Seed test accounts for Super Admin, Finance, and Support.

## Frontend Work

- [x] Verify existing Filament login is the admin entry point.
- [x] Unauthorized Filament access is enforced at panel entry; resource-level actions will be enforced when resources are added.
- [x] Keep client React authentication unchanged.
- [x] Add role labels to demo login documentation.

## API and Routes

- [x] Define reusable staff-role middleware for future `/api` routes.
- [x] Define Laravel Gates for the initial permission matrix.
- [x] Wrong-role and allowed-role middleware access is covered by tests.
- [x] Add staff API endpoint permission tests.

## Tests

- [x] Super Admin can access the admin panel.
- [x] Finance can access the admin panel.
- [x] Support can access the admin panel.
- [x] Client cannot access the admin panel.
- [x] Admin roles cannot access `/app`.
- [x] Unauthorized actions return 403.
- [x] Existing `admin` role migration behavior is implemented.
- [x] Role mass assignment is prevented.
- [x] Demo staff seeding is repeatable.
- [x] Tests pass locally with SQLite PDO enabled.

## Verification

- [x] Run migrations with SQLite/PHP PDO support.
- [x] Run focused authentication and dashboard tests.
- [x] Verify server-side panel access rules.
- [x] Verify direct middleware access is denied server-side.

## Open Decisions

- None for implementation. The requested three-role matrix is implemented.
- Filament or API-only behavior for later modules will be decided when those modules are implemented.
- 2FA remains an optional bonus module.

## Completion Output

Implementation must report files created, files modified, database changes, endpoints, React pages, business logic, test results, known limitations, and the next approved module.

## Completion Report

### Files Created

- `app/Enums/UserRole.php`
- `app/Http/Middleware/EnsureStaffRole.php`
- `database/migrations/2026_12_02_000000_update_user_roles.php`
- `tests/Feature/AdminRolePermissionTest.php`

### Files Modified

- `app/Models/User.php`
- `app/Http/Middleware/EnsureClientRole.php`
- `app/Http/Requests/Auth/LoginRequest.php`
- `app/Providers/AppServiceProvider.php`
- `bootstrap/app.php`
- `database/factories/UserFactory.php`
- `database/seeders/DatabaseSeeder.php`
- `tests/Feature/DashboardTest.php`
- `README.md`

### Database Changes

- Migrates existing `admin` role values to `super_admin`.
- Adds a role index.
- Uses the existing `users.role` column; no new role table was created.

### API Endpoints

- `GET /api/admin/me` returns the authenticated staff profile and role.
- The endpoint requires the `admin` guard and `staff` middleware.

### React Pages

- No React page changes were required.
- Existing Filament login and client React login remain unchanged.

### Business Logic Implemented

- Three staff roles: Super Admin, Finance, and Support.
- Client users remain separate from staff users.
- Filament panel access is restricted to staff roles.
- Laravel Gates implement the initial permission matrix.
- Reusable role middleware enforces staff roles on protected routes.

### Tests

- Staff API/role tests: 9 passed, 23 assertions.
- Complete Laravel suite: 40 passed, 93 assertions.
- A fresh testing migration completed successfully.

### Known Limitations

- No staff-specific Filament resources exist yet, so permissions currently exist as reusable Gates rather than resource-level permissions.
- No business API endpoints exist yet.
- Existing test credentials are demo credentials only.

### Suggested Next Development Task

Module 2: Dashboard, after this module is approved.
