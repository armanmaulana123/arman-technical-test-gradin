# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project context

Single-module Laravel 13 JSON API for **Courier** master data, built as the
Gradin technical test. No UI — only REST endpoints. See [README.md](README.md)
for the full brief and endpoint reference.

## Commands

The system `php` (Homebrew default) is **PHP 7.4**, which is too old for
Laravel 13. Always invoke PHP via the 8.4 binary:

```bash
alias php=/opt/homebrew/opt/php@8.4/bin/php   # one-time per shell
# or call directly: /opt/homebrew/opt/php@8.4/bin/php artisan ...
```

- **Run dev server** — `php artisan serve` (defaults to `:8000`)
- **Run all tests** — `php artisan test` (uses SQLite in-memory; no DB setup)
- **Run a single test** — `php artisan test --filter=test_index_search_matches_all_tokens_across_full_name`
- **Run one test file** — `php artisan test tests/Feature/CourierApiTest.php`
- **Migrate** (Postgres, dev) — `php artisan migrate` (needs `couriers_app` DB)
- **Reset DB** — `php artisan migrate:fresh --force`
- **List routes** — `php artisan route:list --path=api`
- **Format** — `vendor/bin/pint` (Laravel Pint, opinionated PSR-12)

## Dual-database architecture

The app runs against **PostgreSQL** in dev/prod but tests against **SQLite
in-memory** (configured in `phpunit.xml`). Any DB code must work on both:

- Use `LOWER(col) LIKE LOWER(?)`, **never** Postgres-only `ILIKE` — it errors
  on SQLite. See `Courier::scopeSearch()`.
- Index types like `unsignedTinyInteger` and `text` work on both; stick to
  Laravel's schema builder vocab.

## Request/response shape conventions

- Validation lives in `app/Http/Requests/{Store,Update}CourierRequest.php` —
  controllers stay thin and pull `$request->validated()`.
- All responses wrap data via `CourierResource` (under a `data` key).
- After `Courier::create()`, controller calls `->refresh()` so the response
  reflects DB-applied defaults (e.g. `is_active = true`). Tests assert this.
- `index` query string: `search` (multi-token AND, case-insensitive),
  `level=2,3` (CSV, out-of-range silently dropped), `sort=registered_at`
  (maps to `created_at`; default direction flips to `desc`), `per_page` (1..100).

## Test conventions

- One `CourierApiTest` covers all endpoints + filter combinations (21 tests).
- Use `RefreshDatabase` trait + `CourierFactory` (states: `->level($n)`,
  `->inactive()`). Don't add seeders for tests.
- When adding new endpoints, prefer extending `CourierApiTest` over creating
  new files for the same controller, unless a class genuinely grows past ~300
  lines.

## Things not to do

- Don't add `auth:sanctum` or any auth middleware — the brief explicitly skips
  auth, and `routes/api.php` is intentionally unprotected.
- Don't add a `web` UI, blade views, or Vite assets — out of scope.
- Don't switch the test DB away from SQLite in-memory — keeps reviewer
  zero-setup. Postgres-specific features must be guarded or avoided.
