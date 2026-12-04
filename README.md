# Helpdesk Pro

A helpdesk and support-ticket application built with Laravel 12, Livewire 3, Alpine.js and Tailwind CSS 4.

This repository contains **Phase 1 — Project Foundation & UI** (application skeleton, authentication, responsive shell), **Phase 2 — Database Architecture** (schema, models, relationships, factories and seeders), and the **working product layer** on top of it: customers open tickets with attachments, reply, close and reopen them; agents triage, assign, tag, change priority and status, add internal notes and read customer history; admins manage users, departments, categories, priorities, statuses, SLA rules and tags, and review analytics and the audit log.

## Requirements

- PHP 8.2+
- Composer 2
- Node.js 20+
- MySQL 8 (or any Laravel-supported database)

## Installation

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate

# Configure DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env first
php artisan migrate --seed

npm run build
php artisan serve
```

For local development with hot reloading (server, queue, logs and Vite together):

```bash
composer run dev
```

The application is then available at <http://127.0.0.1:8000>. Register an account at `/register` — the form asks whether you are signing up as a **customer** or a **support agent**, and stores the matching role on the account. Sign in at `/login`.

Attachment downloads use the public storage disk, so run `php artisan storage:link` once after installing.

Seeded demo accounts (all with password `password`):

| Role | Email |
| --- | --- |
| Administrator | `admin@helpdesk.test` |
| Support agent | `agent@helpdesk.test` |
| Requester | `requester@helpdesk.test` |

## What is included

| Area | Details |
| --- | --- |
| Framework | Laravel 12, PHP 8.2+ |
| Authentication | Laravel Breeze (Livewire stack) — register, login, password reset, email verification, password confirmation, account deletion |
| Frontend | Livewire 3 (bundles Alpine.js), Tailwind CSS 4 via the Vite plugin |
| Layout | Responsive collapsible sidebar, sticky topbar, user dropdown |
| Theming | Light / dark mode with a toggle, persisted in `localStorage` and defaulting to the OS preference |
| Pages | Landing page, dashboard, ticket queue, ticket detail, new ticket, users, departments, categories, team, analytics, audit log, settings (priorities, statuses, SLA, tags), profile |
| Dashboard | Live KPIs (open, in progress, resolved in the last 30 days, average first response), overdue and unassigned counters, status distribution, recent tickets and agent workload |
| Ticket queue | Search across reference/subject/body, filters for status, priority, department and assignee, sorting, pagination, responsive table/card layouts |
| Ticket detail | Original request, full conversation with internal notes flagged and hidden from requesters, attachment download, metadata, tags, requester/agent context and an activity timeline |
| Customer workflow | Open a ticket (category, priority, description, up to five attachments with a due date derived from the SLA), reply, close and reopen; only your own tickets are visible |
| Agent workflow | Reply or add an internal note, change status and priority, assign/reassign with a routing note, add tags, read full customer history, filter the queue by "assigned to me" or "unassigned" |
| Admin console | User management (create, edit, role, department, activate/deactivate), department and category CRUD, priority targets, status availability, SLA rules, tags |
| Reporting | Analytics with 14-day created/resolved volume, response and resolution averages, SLA compliance, breakdowns by status/priority/department and agent workload; audit log of every tracked action |
| Shell | Role-aware grouped sidebar with live open-ticket counter, global ticket search, notification bell with unread count and mark-all-read |

## Project structure

```
app/
  Enums/                     # TicketStatus, TicketPriority
  Http/Controllers/          # Dashboard, tickets, replies, users, departments, categories,
                             # team, analytics, audit log, settings, notifications
  Http/Controllers/Auth/     # Breeze authentication controllers
  Models/                    # Eloquent models for the whole schema
  Support/                   # AuditLogger, TicketMeta (priorities, statuses, SLA lookups)
  Livewire/                  # Login form + logout action
  View/Components/           # AppLayout / GuestLayout component classes
resources/
  css/app.css                # Tailwind entry point, dark variant, fonts
  js/                        # Vite entry (Alpine ships with Livewire)
  views/
    layouts/app.blade.php    # Application shell
    layouts/guest.blade.php  # Authentication shell
    layouts/partials/        # Sidebar and topbar partials
    components/              # Blade UI components (Breeze + nav-icon, status/priority badges,
                             # avatar, panel, stat-card, page-header, empty-state)
    dashboard.blade.php      # Metrics and recent activity
    tickets/                 # Queue, detail and new-ticket screens
    users/                   # User directory, create/edit forms and customer history
    departments/             # Directory plus create/edit forms
    categories/              # Directory plus create/edit forms
    analytics/               # Reporting dashboard
    audit/                   # Audit log
    settings/                # Priorities, statuses, SLA rules and tags
    team/                    # Team directory
    livewire/                # Volt auth and profile components
routes/
  web.php                    # Dashboard, tickets, directories, notifications, profile, logout
  auth.php                   # Breeze auth routes (Volt)
```

## Database architecture

| Table | Purpose |
| --- | --- |
| `users` | Accounts, extended with `role_id`, `department_id`, `job_title`, `is_active`, `last_seen_at` |
| `roles` | `admin`, `agent`, `requester` |
| `departments` | Support teams, with an optional routing email |
| `categories` | Per-department ticket categories |
| `tickets` | Requester, assigned agent, department, category, status, priority and lifecycle timestamps |
| `ticket_replies` | Thread replies, with an `is_internal` flag for agent-only notes |
| `ticket_attachments` | Files attached to a ticket and/or a specific reply |
| `ticket_status_histories` | Immutable status transition log |
| `ticket_assignments` | Assignment history (who assigned whom, and when) |
| `notifications` | Laravel's database notifications, with the ticket id in the JSON payload |
| `tags` / `tag_ticket` | Agent-facing labels and their many-to-many link to tickets |
| `priorities` | Admin-editable settings per priority: guidance text, default response/resolution hours, order, availability |
| `ticket_statuses` | Admin-editable settings per status: description, order, availability |
| `sla_rules` | Named response/resolution targets, optionally scoped to a priority and/or department |
| `audit_logs` | Actor, event, description, optional subject morph, metadata and IP for every tracked action |

Relationships:

- `User` → `role`, `department`, `tickets` (opened), `assignedTickets`, `replies`, `ticketAssignments`, `attachments`
- `Department` → `users`, `categories`, `tickets`
- `Category` → `department`, `tickets`
- `Ticket` → `requester`, `agent`, `department`, `category`, `replies`, `latestReply`, `attachments`, `statusHistories`, `assignments`, `tags`
- `SlaRule` → `department`; `Priority` → `slaRules`; `AuditLog` → `user`, `subject` (morph)

SLA resolution picks the most specific active rule: department + priority, then department, then priority, then the desk default. The winning rule sets the ticket's `due_at`, and the priority's own hours act as the fallback.

Statuses and priorities are PHP backed enums (`App\Enums\TicketStatus`, `App\Enums\TicketPriority`) cast on the model, so the stored values stay readable while the code gets type safety. Ticket references (`HD-000123`) are generated automatically from the primary key.

Foreign keys default to `nullOnDelete` for soft references (department, category, agent) and `cascadeOnDelete` for data that cannot exist without its ticket. Composite indexes cover the common board/report filters (`status` + `priority`, `assigned_to` + `status`, `user_id` + `status`, `created_at`).

## Screens and access

Everything under `/dashboard`, `/tickets`, `/departments`, `/categories` and `/team` requires an authenticated, verified account.

Admins and agents see every ticket. Requesters only see their own tickets — the queue, dashboard counters and agent workload are scoped accordingly, and opening somebody else's ticket returns `403`. Internal notes on a ticket are hidden from requesters.

The workflow is role-aware: requesters create tickets and reply, close or reopen their own; agents and admins additionally change status and priority, assign tickets, add tags and internal notes. Only admins reach `/users`, `/analytics`, `/audit-log` and `/settings/*`, enforced by the `admin` gate. Every tracked action is written to `audit_logs`.

Internal notes are never shown to requesters, and attachments are only downloadable by the ticket owner or staff.

## Theming notes

Dark mode uses a `.dark` class on `<html>` (see the `@custom-variant dark` rule in `resources/css/app.css`). The class is applied by an inline script in the layouts before first paint for both the application and guest shells, so there is no flash of the wrong theme on load.

The sidebar collapse state and theme choice are stored in `localStorage` under `sidebar-collapsed` and `theme`.

## Testing

```bash
php artisan test
```

Breeze includes feature tests for authentication and profile management under `tests/Feature`.

## Seeding

```bash
php artisan migrate:fresh --seed   # rebuild the schema and load demo data
php artisan db:seed                 # reference data + demo data only
```

`RoleSeeder`, `DepartmentSeeder`, `CategorySeeder`, `PrioritySeeder`, `TicketStatusSeeder`, `SlaRuleSeeder` and `TagSeeder` are idempotent. `HelpdeskSeeder` adds an admin, five agents, fourteen requesters and sixty tickets spread across statuses, priorities and the last two months — each with replies, attachments, tags, status history, assignments and notifications. It skips itself if tickets already exist.

## Roadmap

- **Phase 1 — Project foundation & UI** ✅
- **Phase 2 — Database architecture** ✅
- **Phase 2 UI — dashboard, ticket queue and detail, department/category/team directories** ✅
- **Phase 3 — Ticket lifecycle** (create, attachments, replies, internal notes, close/reopen, status/priority/assignment, tags) ✅
- **Phase 4 — Administration** (users, departments, categories, priorities, statuses, SLA rules, tags, analytics, audit log) ✅ (current)
- Phase 5 onward: notifications on ticket activity, canned responses, email ingestion, knowledge base.

## License

MIT.
