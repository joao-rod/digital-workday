# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Plano de execução

O plano do projeto fica em `.claude/tasks/`. Comece pelo `00-plano-geral.md` (decisões de base, decisões pendentes e a sequência). Cada tarefa é um arquivo `NN-feature.md`, executado em ordem numérica e respeitando o campo **Depende de**. Ao trabalhar numa tarefa, atualize o **Status** (pendente → em andamento → concluída), marque os checkboxes e registre na seção "Decisões" o que for decidido. Tarefas das fases 3 e 4 são esboços: detalhe-as antes de começar.

## Project status

Laravel 13 application (PHP 8.4, Vite 8, Tailwind CSS 4) scaffolded on top of the Docker environment. No domain code yet: follow the plan in `.claude/tasks/` (task 01 done; next is 02).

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
docker compose exec php composer test              # run the test suite (PHPUnit for now, Pest in task 02)
docker compose exec php php artisan test --filter=NomeDoTeste       # single test by name
docker compose exec php php artisan test tests/Feature/ExampleTest.php   # single file
docker compose exec php vendor/bin/pint            # format code (Pint)
docker compose exec php npm run dev                # Vite dev server with HMR (http://localhost:5173)
docker compose exec php npm run build              # production assets
docker compose restart queue                       # reload the worker after code changes
```

Do not use `composer dev` / `php artisan dev` / `composer setup`: they assume a local PHP server and `setup` runs `migrate --force` (see "Comandos restritos").

Notes:
- The repo is bind-mounted at `/var/www/html`. The containers run as `${WWWUSER:-1000}:${WWWGROUP:-1000}` with `HOME=/tmp`, so Composer and npm caches go to `/tmp`.
- `vite.config.js` makes Vite listen on `0.0.0.0:5173` with `hmr.host: 'localhost'`, because it runs inside the container.
- `.env` uses Docker service names as hosts (`DB_HOST=mysql`, `MAIL_HOST=mailpit`). Sessions, cache and queue use the `database` driver, so the app returns HTTP 500 until the migrations have been run.
- Tests use SQLite in memory (`phpunit.xml`) and never touch the development MySQL.
- App timezone stays `UTC`. Display timezone comes from the organization (task 04). Locale is `pt_BR`, with translations from `laravel-lang/common` (dev dependency; it pulls in `laravel/ai` through `laravel-lang/translator`). Add or refresh them with `php artisan lang:update`.
- nginx only routes `/index.php` to PHP-FPM, and dotfiles are denied.

**Database:** MySQL 8.4 was chosen, even though `.claude/START.md` suggests PostgreSQL. The PHP image installs only `pdo_mysql` and `pdo_sqlite`. Keep business logic free of engine-specific features where practical (`.claude/START.md` §6.5).

## IMPORTANT
**Priority**: The file @CLAUDE.local.md should have priority
