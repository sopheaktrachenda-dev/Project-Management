# AGENTS.md — TrackFlow

Guidelines for developers and AI agents (`agy`) working in this repository.

## Stack

- **Framework**: Laravel 13 (PHP 8.4)
- **Database**: SQLite (`database/database.sqlite`), in-memory SQLite for PHPUnit tests
- **Frontend**: Server-rendered Blade views, standalone CSS (`public/css/app.css`), vanilla JS (`public/js/app.js`) with HTML5 drag-and-drop (zero Node/npm build step)
- **Testing & Lint**: PHPUnit 12 (`php artisan test`), Laravel Pint (`./vendor/bin/pint`)

## Essential Commands

```bash
php artisan migrate:fresh --seed   # Rebuild SQLite DB with demo data (1 user per role)
php artisan serve                  # Run local dev server at http://127.0.0.1:8000
php artisan test                   # Run unit + feature test suite
./vendor/bin/pint                  # Format PHP files
./vendor/bin/pint --test           # Check formatting without modifying files
```

## Coding Rules

- **Migrations only**: Never edit the database schema manually; add a new migration.
- **Backed Enums**: Put domain enums in `app/Enums/` and cast them on Eloquent models.
- **Form Requests & Policies**: Validate every mutating HTTP request in `app/Http/Requests/` and enforce authorization via `app/Policies/` (never inline role checks in controllers).
- **Thin controllers, service classes**: Keep business logic in `app/Services/`:
  - `ProjectProfileSuggester` — Lite / Standard / Formal profile rules
  - `WorkingDaysCalculator` — Mon–Fri working-day calculation
  - `ItemKeyGenerator` — Atomic sequential `KEY-N` generation
  - `BoardTransitionService` — Status moves, history, `started_at`, `done_at`, `reopened_count`, blocking
  - `SprintService` — Overlap checks, single active sprint, start checklist/capacity note, completion routing, delete-to-top
  - `BugRoutingService` — S1–S4 routing, recipient preview, Laravel notifications
  - `AttentionFeedService` — Blocked > 3 wd, WIP exceeded, open S1 bugs
- **Prevent N+1 queries**: Always eager-load relationships with `with()` on backlog, board, sprint, and bug listings.
- **No secrets in Git**: Never paste `.env` values, tokens, or passwords into AI prompts or commits.
- **PR workflow**: Feature branch → plan first → implement → `php artisan test` → `./vendor/bin/pint` → review `/diff` → update `docs/AI-LOG.md` → PR with teammate review.
