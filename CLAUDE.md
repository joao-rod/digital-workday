# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Execution plan

The project plan lives in `.claude/tasks/`. Start with `00-plano-geral.md`: it holds the base decisions, the pending decisions and the sequence. Each task is an `NN-feature.md` file, executed in numeric order while respecting its **Depende de** field. Task files are written in pt_BR.

While working on a task:
- update its **Status** (pendente → em andamento → concluída);
- tick its checkboxes;
- record anything decided in its "Decisões" section.

Tasks in phases 3 and 4 are drafts: detail them before starting.

**When finishing a task** (before marking it as concluded or proposing a commit), always run, in this order:

1. `docker compose exec php composer format`: Pint fixes the formatting of all PHP code.
2. `docker compose exec php composer check`: lint, Larastan and the tests. It must pass with no errors.

## Project status

Laravel 13 application (PHP 8.4, Vite 8, Tailwind CSS 4) scaffolded on top of the Docker environment. No domain code yet: follow the plan in `.claude/tasks/` (tasks 01–05 done; task 06 in progress).

The skeleton's own `CLAUDE.md`/`AGENTS.md` (Laravel Boost bootstrap instructions) were intentionally not kept. Laravel Boost is not installed.

`.claude/START.md` is the source of truth for scope: the functional map, white-label requirements, product guidelines, phased roadmap (Phase 1 = operational MVP) and open questions. Read it before designing any module.

## Product summary

"Digital Workday" is a multi-tenant, white-label time-tracking and working-hours management system: clock-ins/outs (marcações), expected schedules (jornadas), hour calculations and balances (cálculos, saldo de horas), adjustments with justification and approval, dashboards (operational, managerial and individual) and reports. Domain language and UI are Brazilian Portuguese.

Planned stack (per `.claude/START.md` §6): Laravel + Filament (admin) + Tailwind CSS (themeable through CSS variables). shadcn/ui is deliberately excluded because Filament uses Livewire, not React. PyWebView is a possible future desktop wrapper.

## Architectural rules from START.md (§7)

These constraints shape the data model and should be enforced from the first migration:

- **Tenant isolation**: every operational record belongs to an organization. Queries, reports and dashboards must be scoped to the current organization. Global (platform) administration is separate from each organization's local administration.
- **Theming is separate from behavior**: branding (logos, colors, login screen, texts) lives in per-organization configuration, never in code changes per client. Theme settings must never affect calculations or permissions.
- **Module enablement is not authorization**: enabling a module for an organization and granting a user access to it are separate settings.
- **History is preserved**: original clock records are never overwritten. Adjustments are stored as separate records with author, timestamp, reason and approval state, and calculations must be explainable ("memória de cálculo") and reprocessable.
- **Calculation rules are configurable per organization** (tolerances, rounding, overtime, hour bank, holidays, absences, period closing). Do not hardcode a single legal or labor rule.

## Development environment (Docker)

Services in `compose.yaml`:

| Service | Purpose | Host access |
|---|---|---|
| `php` | PHP 8.4-FPM with Composer 2 and Node 24/npm. All CLI work runs here | Vite on `127.0.0.1:${VITE_PORT:-5173}` |
| `queue` | `php artisan queue:work` (same image) | — |
| `scheduler` | `php artisan schedule:work` (same image) | — |
| `nginx` | Serves `public/` and forwards to `php:9000` | `http://localhost:${APP_PORT:-8010}` |
| `mysql` | MySQL 8.4 (db/user/pass default `workday`/`workday`/`workday`) | `${DB_FORWARD_PORT:-3306}` |
| `phpmyadmin` | DB UI | `127.0.0.1:${PHPMYADMIN_PORT:-8011}` |
| `mailpit` | Mail catcher (SMTP `mailpit:1025` inside the network) | `127.0.0.1:${MAILPIT_PORT:-8025}` |

All commands run inside the `php` container:

```bash
docker compose up -d --build                       # start the stack
docker compose exec php bash                       # shell in the app container
docker compose exec php composer check             # lint + analyse + test (run before finishing a task)
docker compose exec php composer test              # Pest test suite
docker compose exec php php artisan test --filter="responde na página"    # single test by description
docker compose exec php php artisan test tests/Feature/ExampleTest.php    # single file
docker compose exec php php artisan test --testsuite=Arch                 # one suite (Unit, Feature, Arch)
docker compose exec php composer lint              # Pint in check mode
docker compose exec php composer format            # Pint, fixing files
docker compose exec php composer analyse           # Larastan (level 5, phpstan.neon)
docker compose exec php npm run dev                # Vite dev server with HMR (http://localhost:5173)
docker compose exec php npm run build              # production assets
docker compose restart queue                       # reload the worker after code changes
docker compose exec php php artisan platform:create-admin   # create/promote a platform super admin
docker compose exec php php artisan migrate --seed            # migrations + default super admin (PlatformAdminSeeder)
```

Do not run `php artisan optimize` / `config:cache` in development: cached config and routes go stale. Tests are protected anyway: `phpunit.xml` points the cache paths at files that never exist, and `tests/TestCase.php` aborts unless the database is in-memory SQLite.

Do not use `composer dev` / `php artisan dev` / `composer setup`: they assume a local PHP server and `setup` runs `migrate --force` (see "Comandos restritos").

Notes:
- The repo is bind-mounted at `/var/www/html`. The containers run as `${WWWUSER:-1000}:${WWWGROUP:-1000}` with `HOME=/tmp`, so Composer and npm caches go to `/tmp`.
- `vite.config.js` makes Vite listen on `0.0.0.0:5173` with `hmr.host: 'localhost'`, because it runs inside the container.
- `.env` uses Docker service names as hosts (`DB_HOST=mysql`, `MAIL_HOST=mailpit`). Sessions, cache and queue use the `database` driver, so the app returns HTTP 500 until the migrations have been run.
- App timezone stays `UTC`. Display timezone comes from the organization (task 04). Locale is `pt_BR`, with translations from `laravel-lang/common` (dev dependency; it pulls in `laravel/ai` through `laravel-lang/translator`). Add or refresh them with `php artisan lang:update`.
- nginx only routes `/index.php` to PHP-FPM, and dotfiles are denied.

## Code conventions

- **Layout** (create folders as needed):
  - `app/Models`: Eloquent models (Filament convention)
  - `app/Enums`: backed enums with pt_BR labels (Filament `HasLabel`/`HasColor`)
  - `app/Actions`: use cases, one class per operation (`RecordTimeEntry`, `ApplyAdjustment`…)
  - `app/Domain/Calculation`: pure-PHP calculation engine, with no Eloquent and no facades (enforced by an arch test)
  - `app/Support/Tenancy`: current-organization context (task 04)
  - `app/Filament/{Admin,App}`: resources, pages and widgets of each panel (auto-discovered)
  - `app/Filament/Concerns/ConfiguresPanelDefaults.php`: settings shared by both panels (auth pages, platform branding from `config/platform.php`, middleware). Default brand assets: `public/images/logo{,-dark}.svg`, `logomark.svg`, `public/favicon.{ico,svg}`
- **Language**: code, identifiers, comments and exception messages are in English. UI text (labels, notifications, console prompts) and test descriptions are in pt_BR. Comment only what is not obvious from the code (the why, a constraint, a gotcha); never restate what the code says.
- **Tenancy** (`app/Support/Tenancy`):
  - Operational models use the `BelongsToOrganization` trait. Its `OrganizationScope` fails closed: querying without a current organization throws `App\Exceptions\OrganizationContextException`.
  - `organization_id` is filled from `CurrentOrganization` on create. Jobs and commands wrap their work in `app(CurrentOrganization::class)->run($organization, fn () => ...)`.
  - Platform-level code bypasses the scope explicitly with `Model::withoutOrganizationScope()`.
  - In the `app` panel, Filament's tenant (`/app/{slug}`) is copied into `CurrentOrganization` by persistent tenant middleware. `EnsureOrganizationIsActive` blocks suspended and inactive organizations.
  - Display dates through `OrganizationDateTime`, or through Filament's defaults, which already use the organization's timezone and formats.
  - Every resource scoped to the organization needs a test showing that another organization's record ID in the URL returns 404.
- **Filament tenancy caveat**: resources of the `app` panel are tenant-scoped by Filament through a global scope added to the model itself. That is fine for models owned by an organization (`BelongsToOrganization`). For global models (e.g. `User`, linked through `organization_user`), set `$isScopedToTenant = false` and scope `getEloquentQuery()` explicitly; otherwise every query on that model is filtered during app panel requests. In Livewire tests of tenant resources, call `Filament::bootCurrentPanel()` after `setTenant()`, as a real request would.
- **Users** (`app/Actions/Users`): the global account status (`UserStatus`) changes only through `ChangeUserStatus`, which also ends sessions. In the `app` panel, blocking acts on the membership (`organization_user.is_active`), not on the account. Invitations start from the shared `App\Filament\Actions\InviteUserAction` (used in both panels) and use the `invitations` password broker (72 h) and the `AcceptInvitation` page at `/app/invitation`.
- **Authorization** (`spatie/laravel-permission` with teams on `organization_id`):
  - The permission catalog is the `App\Enums\Permission` enum (`<resource>.<action>`). Default roles and their permissions live in `App\Enums\DefaultRole`; the admin role is locked to every permission.
  - After adding a case, run `php artisan permissions:sync`, which creates the permission and grants it to the default roles of every organization.
  - `ProvisionOrganizationRoles` runs when an organization is created.
  - New members get roles through `AssignMemberRoles`: without an explicit choice, the first member of an organization with no active administrator becomes administrator, and everyone else becomes employee.
  - Check access with `$user->can(Permission::X->value)` or policies (`app/Policies`), never with role names.
  - `CurrentOrganization` sets the spatie team, so wrap jobs and commands in `run()` before checking permissions.
  - Platform admins bypass checks only in the admin panel (`Gate::before` in `AppServiceProvider`).
  - In tests, `actingInOrganization($user, $org)` (`tests/Pest.php`) reproduces an app panel tenant request, and `Organization::factory()->withMembers($user, role: DefaultRole::Admin)` links a member with a role.
- **Branding**: the default palette lives in `App\Support\Branding\Palette` and is applied to both panels by `ConfiguresPanelDefaults`: brand blue (the logo shades), slate gray and semantic colors. Use Filament's responsive APIs (responsive `columns()`/`columnSpan()` arrays, table `Split`/`Stack`) rather than custom CSS.
- **Global behavior** (`AppServiceProvider`): `Model::shouldBeStrict()` outside production (lazy loading, missing attributes and silently discarded mass assignment throw), `Date::use(CarbonImmutable::class)` so `now()`/`Date` return immutable dates, and destructive DB commands are prohibited in production.
- **Tests** (Pest 4, `tests/Pest.php`):
  - `tests/Feature`: boots the app with `RefreshDatabase` on in-memory SQLite (`phpunit.xml`). It never touches the development MySQL.
  - `tests/Unit`: plain tests without the app.
  - `tests/Arch`: architecture rules (Pest presets `php`, `security`, `laravel` plus project rules). Add a rule here when introducing a boundary.
  
  Test descriptions are written in pt_BR.
- **Filament 5** (Livewire 4), two panels registered in `bootstrap/providers.php`:
  - `admin` (`/admin`, `AdminPanelProvider`): only users with `is_platform_admin`
  - `app` (`/app`, `AppPanelProvider`, default panel): organizations, tenant by slug (`/app/{slug}`)

  Access is decided in `User::canAccessPanel()`. Each panel has its own Tailwind theme (`resources/css/filament/{admin,app}/theme.css`, listed in the Vite `input`): run `npm run build` after changing Filament classes or views. `is_platform_admin` is intentionally not fillable; set it only with `forceFill`.
- **Seeders**: `DatabaseSeeder` runs only production-safe seeders. Faker is a dev dependency, so seeders must not use factories. `PlatformAdminSeeder` creates the default super admin from `config/platform.php` (`PLATFORM_ADMIN_*` in `.env`). It is idempotent: an existing email is promoted and its password is left untouched. Without `PLATFORM_ADMIN_PASSWORD` it uses `password` outside production, and in production it generates a random one, printed once. Demo data, when it exists, goes in separate seeders.
- **CI**: `.github/workflows/ci.yml` runs Pint, Larastan and Pest on pushes to `main` and on pull requests.

**Database:** MySQL 8.4 was chosen, even though `.claude/START.md` suggests PostgreSQL. The PHP image installs only `pdo_mysql` and `pdo_sqlite`. Keep business logic free of engine-specific features where practical (`.claude/START.md` §6.5).

## IMPORTANT
**Priority**: The file @CLAUDE.local.md should have priority
