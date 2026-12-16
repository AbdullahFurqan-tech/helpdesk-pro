# HelpDesk Pro

A full-stack support ticket system built with Laravel 12, Livewire 3, Alpine.js and Tailwind CSS 4. Customers open tickets and reply, agents work the queue and collaborate with internal notes, and administrators manage users, departments, SLA rules and reports.

The project shows an end-to-end production workflow: role-based authorization, a REST API with Sanctum tokens, queued notifications, SLA tracking with automatic escalation, automated tests, security hardening and a production deployment setup.

## Features

- **Ticket lifecycle** — customers create tickets with attachments, reply, close and reopen them; agents triage the queue, change status and priority, route tickets between departments, assign agents, add tags and write internal notes.
- **Ticket queue** — live search, filters for status, priority, department, assignee and SLA state, sorting and pagination, all without a page reload.
- **Ticket conversation** — one Livewire thread with public replies and staff-only internal notes. Up to five attachments per message (10 MB each) are validated, renamed and stored on a private disk.
- **SLA management** — every ticket has a response clock and a resolution clock derived from the most specific active SLA rule. A scheduled check marks tickets normal, at risk or breached and escalates the first breach automatically.
- **Notifications** — domain events fan out to database and email notifications through queued jobs with retries, backoff and a failed-jobs table.
- **Reports and analytics** — dashboard totals, charts, six date-ranged reports (volume, resolution time, agent performance, department performance, SLA compliance, customer activity) and an audit log.
- **Administration** — user management, departments, categories, priorities, statuses, SLA rules, tags and a role-permission matrix.
- **REST API** — token-authenticated JSON endpoints for tickets, replies, categories and departments. API errors are always JSON.
- **Responsive interface** — collapsible sidebar, light and dark themes, mobile card layout for the ticket queue.
- **Security** — permission-based authorization, policies, CSRF protection, rate limiting, security headers and hardened production settings.

## Tech Stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.2+, Laravel 12 |
| Authentication | Laravel Breeze (Livewire stack), Laravel Sanctum 4 for API tokens |
| Frontend | Livewire 3, Volt, Alpine.js, Tailwind CSS 4, Vite 7 |
| Database | MySQL 8 (SQLite in-memory for tests) |
| Queue, cache, session | Laravel database drivers (no extra service needed) |
| Testing | Pest 3 / PHPUnit 11 |
| Code style | Laravel Pint |
| Production | Nginx, PHP-FPM, MySQL, Supervisor, Cron |

## Architecture

### Application modules

```
HelpDesk Pro
│
├── Authentication        Register, login, password reset, email verification, Sanctum tokens
│
├── Users                 Admin, Agent, Customer (requester)
│
├── Departments           Support teams, optional routing email
│
├── Categories            Per-department ticket categories
│
├── Tickets               Queue, detail, creation, assignment, status and priority
│   ├── Replies           Public replies and staff-only internal notes
│   ├── Attachments       Private files on tickets and replies
│   ├── Assignments       Assignment history and routing notes
│   └── Status History    Immutable status transition log
│
├── SLA                   Rules, deadlines, state tracking, scheduled sweep, escalation
│
└── Notifications         Domain events, listeners, queued jobs, database + email
```

### Request flow

```
Browser / API client
        │ HTTPS
        ▼
      Nginx ──────────────── static assets (/build)
        │ fastcgi
        ▼
  Laravel 12 (PHP-FPM)
    ├── Web UI: Blade + Livewire 3 + Alpine.js + Tailwind 4
    ├── REST API: /api/v1 with Sanctum bearer tokens
    ├── Events → Listeners → queued Jobs
    ├── Scheduler: helpdesk:check-sla every 5 minutes
    └── MySQL 8: data, sessions, cache, queue, notifications
                        ▲
                        │ jobs table
                Queue worker (Supervisor)
```

### Code layout

```
app/
  Enums/                     # TicketStatus, TicketPriority, SlaStatus, Permission, AuditEvent
  Http/Middleware/           # EnsureUserHasPermission, EnsureAccountIsActive, SecurityHeaders
  Policies/                  # Ticket, User, Department, Category and Role policies
  Http/Controllers/          # Web controllers and Api/V1 API controllers
  Models/                    # Eloquent models for the schema
  Console/Commands/          # helpdesk:check-sla
  Support/                   # TicketWorkflow, SlaTracker, TicketMeta, TicketAttachments,
                             # ReportMetrics, ReportRange, AuditLogger
  Events/ Listeners/         # Ticket events and their listeners
  Notifications/ Jobs/ Mail/ # Notifications, queued jobs and receipt mail
  Livewire/                  # Auth, profile and Tickets components
resources/views/             # Layouts, pages, Livewire views, Blade components, mail
routes/
  web.php                    # Web routes
  api.php                    # /api/v1 routes
  auth.php                   # Breeze auth routes
  console.php                # Scheduled commands
database/
  migrations/ seeders/ factories/
deploy/                      # Nginx, Supervisor, cron and deploy script samples
docs/screenshots/            # Portfolio screenshots
tests/                       # Pest feature and unit tests
```

## Database Structure

| Table | Purpose |
| --- | --- |
| `users` | Accounts with `role_id`, `department_id`, `job_title`, `is_active`, `last_seen_at` |
| `roles` | `admin`, `agent`, `requester` |
| `permissions` / `permission_role` | Every ability and the role-permission matrix |
| `departments` | Support teams with an optional routing email |
| `categories` | Per-department ticket categories |
| `tickets` | Requester, agent, department, category, status, priority, lifecycle timestamps, SLA deadlines, SLA state and escalation marker |
| `ticket_replies` | Thread replies with `is_internal` for agent-only notes |
| `ticket_attachments` | Files attached to a ticket and/or a specific reply |
| `ticket_status_histories` | Immutable status transition log |
| `ticket_assignments` | Assignment history (who assigned whom, when and why) |
| `notifications` | Database notifications with the ticket id in the JSON payload |
| `jobs` / `job_batches` / `failed_jobs` | Queued deliveries and the dead-letter record |
| `personal_access_tokens` | Sanctum API tokens |
| `tags` / `tag_ticket` | Agent-facing labels and their ticket link |
| `priorities` | Guidance text, default SLA hours, order and availability |
| `ticket_statuses` | Status description, order and availability |
| `sla_rules` | Response and resolution targets, scoped by priority and/or department |
| `audit_logs` | Actor, event, description, subject, metadata and IP |
| `sessions`, `cache`, `cache_locks` | Database session and cache stores |

Key relationships:

- `User` → `role`, `department`, `tickets` (opened), `assignedTickets`, `replies`, `ticketAssignments`, `attachments`
- `Department` → `users`, `categories`, `tickets`
- `Category` → `department`, `tickets`
- `Ticket` → `requester`, `agent`, `department`, `category`, `replies`, `latestReply`, `attachments`, `statusHistories`, `assignments`, `tags`
- `SlaRule` → `department`; `Priority` → `slaRules`; `AuditLog` → `user`, `subject` (morph)

SLA resolution picks the most specific active rule: department + priority, then department, then priority, then the desk default. Foreign keys use `nullOnDelete` for soft references and `cascadeOnDelete` for data that cannot exist without its ticket. Composite indexes cover the common queue and report filters.

## Installation

Requirements: PHP 8.2+, Composer 2, Node.js 20+, MySQL 8 (or SQLite for a quick local run).

```bash
git clone https://github.com/AbdullahFurqan-tech/helpdesk-pro.git
cd helpdesk-pro

composer install
npm install

cp .env.example .env
php artisan key:generate

# Set DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env first
php artisan migrate --seed

npm run build
php artisan serve
```

Open <http://127.0.0.1:8000> and sign in, or register a new customer account at `/register`.

For local development with hot reloading (server, queue worker, scheduler, logs and Vite together):

```bash
composer run dev
```

Seeded demo accounts (password: `password`):

| Role | Email |
| --- | --- |
| Administrator | `admin@helpdesk.test` |
| Support agent | `agent@helpdesk.test` |
| Customer (requester) | `requester@helpdesk.test` |

The seeder creates 1 admin, 5 agents, 14 customers and 60 tickets with replies, tags, assignments and notifications.

## Environment Setup

Copy `.env.example` to `.env` for local development. For a server, copy `.env.production.example` and fill in the values marked `CHANGE_ME`.

| Group | Keys | Notes |
| --- | --- | --- |
| Application | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` | `APP_DEBUG=false` in production |
| Database | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL 8 in production; SQLite works locally |
| Session | `SESSION_DRIVER=database`, `SESSION_ENCRYPT`, `SESSION_SECURE_COOKIE` | Database driver needs no extra service |
| Cache and queue | `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `HELPDESK_NOTIFICATION_QUEUE=notifications` | Worker listens on `notifications,default` |
| Mail | `MAIL_*` | `log` locally; SMTP in production |
| Attachments | `HELPDESK_ATTACHMENT_DISK=local` | Private disk, served through the authorizing route |
| SLA | `HELPDESK_SLA_AT_RISK_PERCENT`, `HELPDESK_SLA_AT_RISK_MIN_MINUTES` | Warning window before a deadline |
| API | `SANCTUM_EXPIRATION`, `SANCTUM_TOKEN_PREFIX`, `CORS_ALLOWED_ORIGINS` | Tokens expire after 7 days by default |
| Proxies | `TRUSTED_PROXIES` | Set when a load balancer sits in front of Nginx |

Secrets (`.env`, `.env.production`) are ignored by git. Keep them out of the repository.

## Authentication

- **Web** — Laravel Breeze (Livewire stack): registration, login, password reset, email verification, password confirmation and logout. Public registration creates a customer (requester) account only; agents and administrators are created by an administrator in **Users**.
- **Deactivated accounts** — the `active` middleware signs out a deactivated user mid-session and blocks API access immediately.
- **API** — Laravel Sanctum bearer tokens. There is no public token endpoint; an administrator issues a token on the server with `php artisan tinker` (see [API Documentation](#api-documentation)).
- **Token expiry** — tokens expire after `SANCTUM_EXPIRATION` minutes (10080 = 7 days by default). Revoking a token or deactivating its user cuts off access at once.

## Authorization

Access control is permission based. `App\Enums\Permission` declares every ability; the `permissions` table and the `permission_role` pivot hold what each role may do. Gates, policies, middleware and the interface all read from that one matrix.

| Role | May |
| --- | --- |
| Administrator | Everything: users, roles, departments, categories, settings, reports, all tickets, assignment |
| Support agent | View assigned tickets and the unassigned queue, reply, add internal notes, change status, priority and tags |
| Customer (requester) | Create tickets, view and reply to their own tickets |

Administrators always hold every permission; their matrix is read-only so the desk cannot lock itself out.

- **Gates** — one gate per permission (`tickets.assign`, `users.manage`, ...) so Blade uses `@can('roles.manage')`.
- **Policies** — `TicketPolicy`, `UserPolicy`, `DepartmentPolicy`, `CategoryPolicy` and `RolePolicy` answer model-level questions. Controllers call `$this->authorize(...)` and never trust the URL.
- **Middleware** — `permission:...` guards every administration route group and agent action; `active` blocks deactivated accounts.
- **Scoping** — `Ticket::visibleTo()` is the single rule behind the queue, dashboard counters and sidebar badge.
- **Role management** — `/settings/roles` shows the matrix per role and saves changes to the audit log.

In practice: agents see the unassigned queue and their own tickets (another agent's ticket returns `403`); customers see only their own tickets; internal notes and their attachments never reach customers.

## API Documentation

Base URL: `/api/v1`. All routes require an `Authorization: Bearer <token>` header and accept JSON. The API is outside the web middleware group, so it uses tokens (not session cookies or CSRF tokens).

### Create a token

```bash
php artisan tinker
>>> $user = App\Models\User::where('email', 'agent@helpdesk.test')->first();
>>> echo $user->createToken('desktop-client')->plainTextToken;
```

### Endpoints

| Method | Endpoint | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/tickets` | Any authenticated user | Paginated tickets the user may see |
| `POST` | `/api/v1/tickets` | Users with `tickets.create` | Create a ticket |
| `GET` | `/api/v1/tickets/{ticket}` | Users who may view the ticket | Ticket with requester, agent, department, category and latest reply |
| `GET` | `/api/v1/tickets/{ticket}/replies` | Users who may view the ticket | Replies (internal notes hidden from customers) |
| `POST` | `/api/v1/tickets/{ticket}/replies` | Users who may reply | Add a reply; `is_internal` needs the internal-notes permission |
| `GET` | `/api/v1/categories` | Any authenticated user | Paginated categories, optional `?department={id}` filter |
| `GET` | `/api/v1/departments` | Any authenticated user | Paginated departments with user, category and ticket counts |

Pagination: `?page=1&per_page=25` (`per_page` defaults to 25, maximum 100). Responses include `data`, `links` and `meta`.

### Examples

```bash
# List visible tickets
curl -H "Authorization: Bearer <token>" \
     -H "Accept: application/json" \
     http://127.0.0.1:8000/api/v1/tickets

# Create a ticket
curl -X POST http://127.0.0.1:8000/api/v1/tickets \
     -H "Authorization: Bearer <token>" \
     -H "Content-Type: application/json" \
     -H "Accept: application/json" \
     -d '{"subject":"VPN not connecting","description":"Cannot connect from home.","category_id":1,"priority":"high"}'

# Reply to a ticket
curl -X POST http://127.0.0.1:8000/api/v1/tickets/12/replies \
     -H "Authorization: Bearer <token>" \
     -H "Content-Type: application/json" \
     -H "Accept: application/json" \
     -d '{"body":"Please try restarting the VPN client."}'
```

Create-ticket fields: `subject` (required, max 150), `description` (required, max 5000), `category_id` (required, active category) and `priority` (required, active priority: `low`, `medium`, `high`, `urgent`). The requester comes from the token and the department from the category, so a client cannot set them. Reply fields: `body` (required, max 5000) and `is_internal` (optional boolean).

### Status codes

| Code | Meaning |
| --- | --- |
| `200` | Success |
| `201` | Ticket or reply created |
| `401` | Missing, invalid, revoked or expired token |
| `403` | Policy denied, or account deactivated (its tokens are deleted) |
| `404` | Resource not found |
| `422` | Validation error, or reply to a closed ticket |
| `429` | Rate limit exceeded (60 requests per minute per user or IP) |

API errors are always JSON, even without an `Accept` header.

## Testing

```bash
php artisan test
```

The suite runs on SQLite in-memory with array cache, array session, array mail and the sync queue. It covers **243 tests** with about 1,260 assertions.

| Area | What it checks |
| --- | --- |
| Authentication | Registration, login, password reset, verification, profile updates |
| Authorization | Role matrix, gates, ticket visibility and actions per role, role management, route access, deactivated accounts |
| API | Token authentication, visibility scoping, pagination, validation, replies, forbidden access, rate limits, mass-assignment guards |
| Tickets and conversation | Creation, replies, internal notes, attachments, private storage, sanitised names, download authorization |
| SLA | Deadline resolution, normal → at risk → breached, response clock, scheduled sweep, escalation exactly once |
| Notifications | Event → listener → job chain, audiences, internal notes, receipt email, failed jobs |
| Reports | Dashboard totals per role, report access, period filter, averages, medians and compliance |
| Livewire | Queue search, filters, sorting, status and priority updates, assignment, routing, create form |
| Security | Security headers, token expiry, upload rejection, XSS escaping, API scoping |

Code style:

```bash
vendor/bin/pint --test
```

## Screenshots

| Dashboard | Ticket list |
| --- | --- |
| ![Dashboard](docs/screenshots/dashboard.png) | ![Ticket list](docs/screenshots/ticket-list.png) |

| Ticket details | Ticket conversation |
| --- | --- |
| ![Ticket details](docs/screenshots/ticket-details.png) | ![Ticket conversation](docs/screenshots/ticket-conversation.png) |

| Admin panel | Reports |
| --- | --- |
| ![Admin panel](docs/screenshots/admin-panel.png) | ![Ticket volume report](docs/screenshots/reports.png) |

### Mobile UI

<img src="docs/screenshots/mobile-ui.png" alt="Mobile ticket list" width="320">

## Security

- **Passwords** — hashed with bcrypt (cost 12 in production; 4 in tests).
- **Authorization everywhere** — policies, gates, permission middleware and `Ticket::visibleTo()` protect web and API routes; direct URL access is checked, not hidden.
- **Validation** — form requests and server-side rules limit lengths, active categories and priorities; `per_page` is clamped; API mass assignment is blocked because only whitelisted fields are accepted.
- **Uploads** — up to five files per message, 10 MB each, allowlisted extensions and MIME types, random storage paths, sanitised display names and private disk storage. Files are downloaded only through the policy-checked route.
- **XSS and CSRF** — Blade escapes output; web forms use CSRF tokens; the API stays outside the web session middleware.
- **Security headers** — `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` and HSTS on HTTPS responses. A Content-Security-Policy is left to the web server because Livewire and Vite use inline bootstrap scripts.
- **Rate limiting** — the API allows 60 requests per minute per user or IP; login and password reset have their own limiters.
- **Tokens** — Sanctum tokens expire by configuration and are deleted when an account is deactivated.
- **Audit trail** — ticket, assignment, status and role changes are written to `audit_logs` with actor and IP.
- **Production hardening** — `APP_DEBUG=false`, forced HTTPS URLs, encrypted secure session cookies, trusted proxy support, generic error pages with details in logs, and JSON errors for `/api/*`.
- **Known limits** — email verification is available but not enforced on ticket routes; no CSP is set by the application; `.env` files are excluded from git.

## Deployment

The application runs behind Nginx, PHP-FPM, MySQL and a queue worker, with cron running the scheduler. Sample files live in `deploy/`:

| File | Use |
| --- | --- |
| `.env.production.example` | Production environment template; copy to `.env` and fill in `CHANGE_ME` values |
| `deploy/nginx.conf` | Nginx site with HTTPS redirect, PHP-FPM, 12 MB upload limit and cached `/build/` assets |
| `deploy/supervisor-helpdesk.conf` | Supervisor program for `queue:work --queue=notifications,default` |
| `deploy/scheduler.cron` | Cron line that runs `php artisan schedule:run` every minute |
| `deploy/deploy.sh` | Deploy script: maintenance mode, packages, migrations, storage link, caches, worker restart |

### First deploy

```bash
# 1. Code and environment
git clone https://github.com/AbdullahFurqan-tech/helpdesk-pro.git /var/www/helpdesk-pro
cd /var/www/helpdesk-pro
cp .env.production.example .env
# Edit .env: APP_KEY, APP_URL, DB_*, MAIL_*, CORS_ALLOWED_ORIGINS
php artisan key:generate --show   # paste the value into APP_KEY

# 2. Assets
npm ci && npm run build

# 3. Packages, database and caches
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
php artisan optimize          # config, events, routes and views

# 4. Services (see deploy/)
sudo cp deploy/supervisor-helpdesk.conf /etc/supervisor/conf.d/helpdesk.conf
sudo supervisorctl reread && sudo supervisorctl update
crontab -e                    # add the line from deploy/scheduler.cron
sudo cp deploy/nginx.conf /etc/nginx/sites-available/helpdesk.conf
sudo ln -s ../sites-available/helpdesk.conf /etc/nginx/sites-enabled/helpdesk.conf
sudo nginx -t && sudo systemctl reload nginx
```

After the first deploy, run `deploy/deploy.sh` (or `BUILD_ASSETS=1 deploy/deploy.sh` when the server builds the frontend). It enters maintenance mode, installs packages, runs new migrations, recreates the storage link, rebuilds caches, restarts the queue worker and brings the app back online. If a step fails, the script still ends maintenance mode.

### Production notes

- **Environment** — `APP_ENV=production`, `APP_DEBUG=false` and a new `APP_KEY`. Debug mode exposes stack traces and secrets.
- **Database** — use a dedicated MySQL user, not root. Back up before each release.
- **Queue** — `QUEUE_CONNECTION=database`; Supervisor keeps `queue:work --queue=notifications,default --tries=3 --timeout=60` running. Failed jobs stay in `failed_jobs` (`php artisan queue:failed`, `queue:retry all`). Worker timeout (60s) is below `retry_after` (90s).
- **Scheduler** — one cron entry runs `schedule:run` every minute; `helpdesk:check-sla` runs every five minutes without overlapping. Do not run `schedule:work` in production.
- **Storage** — `storage:link` creates the public link; ticket attachments use the private `local` disk. Back up `storage/app/private` with the database.
- **Cache and session** — database drivers need no extra service. `php artisan optimize` caches config, routes, events and views; rerun it after config, route or code changes.
- **Logging** — `LOG_STACK=daily` with `LOG_LEVEL=warning` keeps 14 rotating files in `storage/logs`; the worker also writes `storage/logs/queue-worker.log`.
- **Errors and health** — with debug off, users see a generic page and details go to the log. `GET /up` is the health check.
- **HTTPS** — session cookies are encrypted and secure; production URLs use HTTPS. Set `TRUSTED_PROXIES` when a load balancer sits in front of Nginx.
- **Secrets** — `.env` and `.env.production` are ignored by git. Restrict their file permissions.

## License

MIT — see [LICENSE](LICENSE).
