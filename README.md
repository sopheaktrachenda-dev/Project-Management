# Project-Managemen
# TrackFlow

TrackFlow is a lightweight, role-based agile project management application built with **Laravel 13**, **SQLite**, and server-rendered **Blade** views. It runs with zero Node/npm build steps using standalone CSS and vanilla JavaScript with HTML5 drag-and-drop.

## Features

- **Role-Based Access Control (Policies)**: Fine-grained authorization enforced via Laravel Policies across five roles (`Admin`, `Project Manager`, `Product Owner`, `Developer`, `QA`). Developers and QA are restricted to projects they are assigned to.
- **Project Intake & Profile Suggestions**: Automatically suggests a project delivery profile (`Lite`, `Standard`, or `Formal`) based on team size, duration, external customer involvement, contract status, and criticality:
  - **Formal**: External customer, contract, or high criticality.
  - **Lite**: Team size `<= 3` and duration `<= 6` weeks (without Formal triggers). Sprints are hidden on Lite projects.
  - **Standard**: Everything else.
- **Backlog Management**: Create, edit, delete, and reorder Epics, Stories, Tasks, and Bugs with atomic sequential item keys (e.g., `TMP-1`, `TMP-2`). Includes story points, priority, acceptance criteria, epic grouping, and sprint assignment.
- **Kanban Board**: Four ordered columns (`To do`, `In progress`, `Review`, `Done`) with configurable WIP limits, HTML5 drag-and-drop transitions, full status history tracking (`item_status_histories`), `started_at`/`done_at` timestamps, reopen counting (`reopened_count`), and item blocking with reason and owner.
- **Sprint Lifecycle** *(Standard & Formal projects)*: Plan, start, and complete sprints with date-overlap validation, a single active sprint constraint, capacity checks (requiring an over-capacity note if exceeded), completion routing for unfinished items (move to a planned sprint or top of backlog), and safe deletion of planned sprints that returns items to the top of the backlog. Completed sprints are read-only.
- **Bug Reporting & Automatic Routing**: Log bugs (`S1`–`S4`) with environment, steps to reproduce, expected/actual results, and optional related work item:
  - **S1 (Critical)**: Added immediately to the active sprint (or top of backlog if none), assigned to the related item's assignee if present, and notifies PM, PO, and that developer.
  - **S2 (High)**: Placed at the top of the backlog flagged `plan within 1 working day`, and notifies PM and PO.
  - **S3 (Medium) / S4 (Low)**: Placed at the top of the backlog flagged `Needs triage` (no notifications).
- **Attention Feed**: Surfaces actionable risks per project:
  - Items blocked for more than **3 working days** (Mon–Fri, via `WorkingDaysCalculator`).
  - Board columns currently exceeding their **WIP limit**.
  - Open **S1** bug reports (whose linked work item is not `Done`).
- **In-App Notifications**: Database-backed notification center for bug alerts with mark-all-as-read support.

## Tech Stack

- **Backend**: Laravel 13 (`^13.17`), PHP `^8.3` (configured for PHP 8.4)
- **Database**: SQLite (`database/database.sqlite`); in-memory SQLite for automated tests
- **Frontend**: Blade templates, standalone CSS (`public/css/app.css`), vanilla JS (`public/js/app.js`)
- **Testing & Code Style**: PHPUnit 12, Laravel Pint

## Requirements

- PHP 8.3+ (8.4 recommended) with SQLite, `mbstring`, and `curl` extensions enabled
- Composer

*(No Node.js or npm build step is required.)*

## Getting Started

1. **Install PHP dependencies**

   ```bash
   composer install
   ```

2. **Configure environment**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   On Windows PowerShell:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. **Create and seed the SQLite database**

   ```bash
   php artisan migrate:fresh --seed
   ```

   > **Note:** Make sure `database/database.sqlite` exists (create an empty file if needed before migrating).

4. **Start the local development server**

   ```bash
   php artisan serve
   ```

   Open [http://127.0.0.1:8000](http://127.0.0.1:8000) in your browser.

## Demo Data & Accounts

Running `php artisan migrate:fresh --seed` creates three sample projects demonstrating different profiles and visibility rules:

| Key | Project Name | Profile | Status | Notes |
| --- | --- | --- | --- | --- |
| `TMP` | TrackFlow Customer Portal | Formal | Active | Visible to all roles; includes completed/active/planned sprints, an item blocked > 3 working days, WIP overflow (`In progress`), and seeded S1–S3 bugs |
| `OPS` | Internal Ops Automation | Standard | Active | Hidden from QA demo account |
| `FIX` | Docs Landing Refresh | Lite | Draft | Sprints hidden; hidden from Dev and QA demo accounts |

Seeded accounts (one per role; see [`database/seeders/DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php) for the local demo login password):

| Role | Email | Name |
| --- | --- | --- |
| Admin | `admin@trackflow.test` | Alice Admin |
| Project Manager | `pm@trackflow.test` | Priya Manager |
| Product Owner | `po@trackflow.test` | Omar Owner |
| Developer | `dev@trackflow.test` | Devon Coder |
| QA | `qa@trackflow.test` | Quinn Tester |

## Testing & Formatting

```bash
php artisan test              # Run unit and feature tests (in-memory SQLite)
./vendor/bin/pint --test      # Check code style without modifying files
./vendor/bin/pint             # Format PHP files
```

Test suites live under [`tests/Unit/`](tests/Unit/) and [`tests/Feature/`](tests/Feature/), covering profile suggestions, working-day calculations, auth & policies, backlog management, board transitions & WIP limits, sprint lifecycle, bug routing, and the attention feed.

## Architecture Overview

TrackFlow keeps controllers thin and places domain rules in dedicated service classes, backed enums, form requests, and policies:

```text
app/
├── Enums/          # Backed domain enums (UserRole, ProjectProfile, ItemStatus, BugSeverity, etc.)
├── Http/
│   ├── Controllers/# Auth, Dashboard, Project, Backlog, Board, Sprint, BugReport, AttentionFeed, Notification
│   └── Requests/   # Validation for all mutating requests
├── Models/         # User, Project, BoardColumn, Sprint, WorkItem, ItemStatusHistory, BugReport
├── Notifications/  # BugReportedNotification
├── Policies/       # ProjectPolicy, WorkItemPolicy, SprintPolicy, BugReportPolicy
└── Services/
    ├── ProjectProfileSuggester.php   # Lite / Standard / Formal suggestion & explanation
    ├── WorkingDaysCalculator.php     # Mon–Fri working-day calculation
    ├── ItemKeyGenerator.php          # Atomic sequential KEY-N generation
    ├── BoardTransitionService.php    # Status moves, history, started/done/reopened, blocking
    ├── SprintService.php             # Overlap checks, active sprint rules, completion & delete routing
    ├── BugRoutingService.php         # S1–S4 routing, recipient preview, notifications
    └── AttentionFeedService.php      # Blocked > 3 wd, WIP exceeded, open S1 bugs
```

### Role Permissions Summary

| Capability | Admin / PM | Product Owner | Developer / QA |
| --- | :---: | :---: | :---: |
| View all projects | Yes | Yes | Assigned only |
| Create, edit, activate projects & manage members | Yes | No | No |
| Manage board WIP limits | Yes | No | No |
| Create, update, move, reorder work items | Yes | Yes | Assigned projects only |
| Delete work items | Yes | Own reported | Own reported |
| Create, edit, start, complete, delete sprints *(non-Lite)* | Yes | No | No |
| View sprints *(non-Lite)* | Yes | Yes | Assigned projects only |
| Report & view bugs | Yes | Yes | Assigned projects only |

*(Completed sprints and their work items are read-only for all roles.)*

## Key Routes

| Method / Path | Description |
| --- | --- |
| `GET /login`, `POST /logout` | Session authentication |
| `GET /` | Role-aware dashboard |
| `GET /notifications` | View notifications & mark all read |
| `Resource /projects` | Create, view, edit, and activate projects |
| `GET /projects/{project}/backlog` | Backlog listing, create, edit, delete, reorder |
| `GET /projects/{project}/board` | Kanban board, WIP limits, drag-and-drop move, block/unblock |
| `GET /projects/{project}/sprints` | Sprint planning, start, complete, delete *(Standard & Formal)* |
| `GET /projects/{project}/bugs` | Bug list and severity-routed bug report creation |
| `GET /projects/{project}/attention` | Attention Feed (blocked > 3 wd, WIP exceeded, open S1 bugs) |

## Documentation & Conventions

- **Database ER diagram**: [`docs/DATABASE.md`](docs/DATABASE.md)
- **Developer & AI agent guidelines**: [`AGENTS.md`](AGENTS.md)
- **AI session log**: [`docs/AI-LOG.md`](docs/AI-LOG.md)

## Contributing

1. Create a feature branch and plan changes before editing.
2. Add schema changes via new migrations only and keep queries eager-loaded (`with()`) to prevent N+1 issues.
3. Validate mutating requests in `app/Http/Requests/` and enforce authorization in `app/Policies/`.
4. Run `php artisan test` and `./vendor/bin/pint` before opening a PR.
5. Update `docs/AI-LOG.md` for AI-assisted sessions.
6. Never commit secrets, tokens, or `.env` values.
