# Helpdesk Pro

A helpdesk and support-ticket application built with Laravel 12, Livewire 3, Alpine.js and Tailwind CSS 4.

This repository contains **Phase 1 — Project Foundation & UI** (application skeleton, authentication, responsive shell), **Phase 2 — Database Architecture** (schema, models, relationships, factories and seeders), and the **working product layer** on top of it: customers open tickets with attachments, reply, close and reopen them; agents triage, assign, tag, change priority and status, add internal notes and read customer history; admins manage users, departments, categories, priorities, statuses, SLA rules and tags, and review analytics and the audit log.

**Phase 5 — Livewire ticket interface** turns the queue and the ticket detail screen into interactive components: searching, filtering, sorting and pagination, plus status, priority, assignment and routing updates, all happen in place without a full page reload.

**Phase 6 — Replies, internal notes and attachments** turns each ticket into a conversation: requesters and agents reply in a Livewire thread, agents and administrators can switch a message to an internal note that the requester never sees, and every message can carry validated, privately stored attachments that are downloaded (or deleted) only through the authorising route.

**Phase 8 — SLA management and the scheduler** puts every ticket on two clocks: a response deadline and a resolution deadline derived from the winning SLA rule. A five-minute scheduled check marks tickets normal, at risk or breached, and escalates the first breach automatically.

**Phase 9 — Admin dashboard and reports** replaces the placeholder cards with live database statistics: total, open, pending and resolved tickets, a fourteen-day intake chart and breakdowns by status, priority, department, agent and SLA state. Six date-ranged reports cover ticket volume, resolution time, agent performance, department performance, SLA compliance and customer activity.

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

Ticket attachments are written to a private storage disk (outside the web root) and served only through the authorising download route, so `php artisan storage:link` is not required for them. Set `HELPDESK_ATTACHMENT_DISK` to use a different disk.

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
| Dashboard | Live totals (total, open, pending, resolved), in-progress, unassigned and overdue counters, average first response, 14-day created/resolved chart, breakdowns by status, priority, department and SLA state, agent performance and recent tickets |
| Ticket queue | Live search across reference/subject/body, filters for status, priority, department and assignee, sorting and pagination — all without a page reload — plus responsive table/card layouts |
| Ticket detail | Original request, full conversation with internal notes flagged and hidden from requesters, attachment download, metadata, tags, requester/agent context, department routing and an activity timeline |
| Conversation | `TicketConversation` renders the original request, the public replies and the agent-only notes as one thread, and posts new messages in place: a staff reply claims an open ticket, a requester reply restarts a pending one, and only a public staff reply counts as the first response |
| Attachments | Up to five files per message, 10 MB each, limited to images, PDF, text/log/CSV, Office documents and ZIP; the type and size are checked again on the server, files get a random path and a sanitised display name, and uploads on internal notes stay hidden from requesters |
| Customer workflow | Open a ticket (category, priority, description, up to five attachments with a due date derived from the SLA), reply, close and reopen; only your own tickets are visible |
| Agent workflow | Reply or add an internal note, change status and priority, assign/reassign with a routing note, add tags, read full customer history, filter the queue by "assigned to me" or "unassigned" |
| Admin console | User management (create, edit, role, department, activate/deactivate), department and category CRUD, priority targets, status availability, SLA rules, tags |
| Ticket routing | Assign or reassign a ticket to an agent, and move it between departments (the SLA due date is recalculated from the new department) |
| Livewire interface | `TicketList`, `TicketSearch`, `TicketFilters`, `TicketCreate`, `TicketDetails`, `TicketStatus` and `TicketAssignment` components drive the queue, the create form and the detail screen; badge, details and triage panels refresh in place after every change |
| Reporting | Six date-ranged reports — ticket volume, resolution time, agent performance, department performance, SLA compliance and customer activity — plus the 14-day analytics screen and the audit log of every tracked action |
| Shell | Role-aware grouped sidebar with live open-ticket counter, global ticket search, notification bell with unread count and mark-all-read |
| Notifications | Ticket events fan out to database and email notifications, delivered by queued jobs with retries and backoff on their own `notifications` queue |
| Failed jobs | A delivery that exhausts its retries is kept in `failed_jobs` with the exception and its ticket context, ready to inspect and replay |
| SLA management | Every ticket runs a response clock (stops at the first public staff reply) and a resolution clock (stops when resolved), both derived from the most specific active SLA rule; the live state is normal, at risk or breached |
| Scheduler | `php artisan schedule:work` runs `helpdesk:check-sla` every five minutes without overlapping, writing the SLA snapshot and raising the breach event |
| Automatic escalation | A missed deadline moves the ticket one priority step up once, stamps `escalated_at`, writes the audit entry and notifies the administrators and the assigned agent |

## Project structure

```
app/
  Enums/                     # TicketStatus, TicketPriority, Permission (the ability list)
  Http/Middleware/           # EnsureUserHasPermission, EnsureAccountIsActive
  Policies/                  # Ticket, User, Department, Category and Role policies
  Http/Controllers/          # Dashboard, tickets, replies, users, roles, departments,
                             # categories, team, analytics, audit log, settings, notifications
  Http/Controllers/Auth/     # Breeze authentication controllers
  Models/                    # Eloquent models for the whole schema
  Console/Commands/          # helpdesk:check-sla — the scheduled SLA sweep and escalation
  Support/                   # AuditLogger, TicketMeta (lookups), TicketWorkflow (ticket writes),
                             # TicketAttachments (validation, private storage, safe names, deletion),
                             # SlaTracker (deadlines, states, sweep, escalation trigger),
                             # ReportMetrics (every dashboard and report figure), ReportRange (periods)
  Events/                    # TicketCreated, TicketAssigned, TicketReplied, TicketStatusChanged
  Listeners/                 # SendTicketCreatedNotification, NotifyAssignedAgent,
                             # NotifyCustomerOfReply, NotifyCustomerOfStatusChange
  Notifications/             # TicketNotification base plus one notification per event
  Jobs/                      # ProcessNotificationJob, SendEmailJob
  Mail/                      # TicketReceiptMail
  Livewire/                  # Auth and profile components, plus Livewire/Tickets/*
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
    reports/                 # Six date-ranged reports plus the report index
    audit/                   # Audit log
    settings/                # Priorities, statuses, SLA rules, tags and the role matrix
    team/                    # Team directory
    livewire/                # Volt auth and profile components
    livewire/tickets/        # TicketList, TicketSearch, TicketFilters, TicketCreate,
                             # TicketDetails, TicketStatus, TicketAssignment and TicketConversation views
    mail/                    # Ticket receipt email sent by SendEmailJob
routes/
  web.php                    # Dashboard, tickets, directories, notifications, profile, logout
  console.php                # Scheduled commands (the five-minute SLA check)
  auth.php                   # Breeze auth routes (Volt)
```

## Database architecture

| Table | Purpose |
| --- | --- |
| `users` | Accounts, extended with `role_id`, `department_id`, `job_title`, `is_active`, `last_seen_at` |
| `roles` | `admin`, `agent`, `requester` |
| `permissions` / `permission_role` | Every ability in the desk, and the role → permission matrix that grants it |
| `departments` | Support teams, with an optional routing email |
| `categories` | Per-department ticket categories |
| `tickets` | Requester, assigned agent, department, category, status, priority, lifecycle timestamps, both SLA deadlines, the SLA state snapshot and the escalation marker |
| `ticket_replies` | Thread replies, with an `is_internal` flag for agent-only notes |
| `ticket_attachments` | Files attached to a ticket and/or a specific reply |
| `ticket_status_histories` | Immutable status transition log |
| `ticket_assignments` | Assignment history (who assigned whom, and when) |
| `notifications` | Laravel's database notifications, with the ticket id in the JSON payload |
| `jobs` / `job_batches` / `failed_jobs` | Queued deliveries, batches, and the dead-letter record for jobs that exhausted their retries |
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

## Roles and authorization

Access control is permission based, not role-shaped `if` statements. `App\Enums\Permission` declares every ability in the desk; the `permissions` table and the `permission_role` pivot hold what each role may do; and gates, policies, middleware and the interface all read from that one matrix.

| Role | May |
| --- | --- |
| Administrator | Everything: users, roles, departments, categories, settings, reports, all tickets, assignment |
| Support agent | View assigned tickets and the unassigned queue, reply, add internal notes, change status, priority and tags |
| Requester (customer) | Create tickets, view and reply to their own |

Administrators always hold every permission. Their matrix is read-only, so the desk cannot be locked out of its own administration.

- **Gates** — one gate per permission (`users.manage`, `tickets.assign`, …) so Blade can use `@can('roles.manage')`.
- **Policies** — `TicketPolicy`, `UserPolicy`, `DepartmentPolicy`, `CategoryPolicy` and `RolePolicy` answer the model-level questions (may this user read *this* ticket, assign it, settle it). Controllers call `$this->authorize(...)` and never trust the URL.
- **Middleware** — `permission:...` guards every administration route group (and each agent ticket action), and `active` signs a deactivated account out mid-session.
- **Role management** — `/settings/roles` shows the matrix per role and saves changes; updates are written to the audit log.
- **Scoping** — `Ticket::visibleTo()` is the single rule behind the queue, the dashboard counters and the sidebar badge, so no screen can disagree with the policy.

Where the roles land in practice:

- Agents see the unassigned queue plus the tickets assigned to them; another agent's ticket returns `403`.
- Requesters only ever see their own tickets, in the queue and on the dashboard; anybody else's returns `403`.
- Only administrators assign tickets, manage accounts, roles, catalogues, settings and reports.
- Internal notes are never shown to requesters, and attachments are only downloadable by people who can read the ticket.

Everything under `/dashboard`, `/tickets`, `/departments`, `/categories` and `/team` requires an authenticated, verified, active account.

## Events, notifications and queues

Every ticket write goes through `App\Support\TicketWorkflow`, which dispatches a domain event once the database transaction has been committed:

| Event | Fired when | Listener |
| --- | --- | --- |
| `TicketCreated` | a requester opens a ticket | `SendTicketCreatedNotification` — notifies active administrators and the department's agents, and emails the requester a receipt |
| `TicketAssigned` | a ticket is routed to an agent, or back to the queue | `NotifyAssignedAgent` — notifies the new agent; unassignment and self-assignment stay silent |
| `TicketReplied` | a reply or an internal note is added | `NotifyCustomerOfReply` — notifies the customer of a public staff reply, or the assigned agent (administrators when unassigned) of a customer reply; internal notes notify nobody |
| `TicketStatusChanged` | any status move, including close and reopen | `NotifyCustomerOfStatusChange` — notifies the requester and the assigned agent, never the person who made the change |

Listeners live in `app/Listeners` and are discovered automatically. They decide the audience and queue work; they never send anything themselves, so a slow mail server cannot delay a request.

- **Notifications** extend `App\Notifications\TicketNotification` and use the `database` channel (the topbar bell) plus `mail`. Only scalars are held — ticket id, reference, subject, message and link — so the JSON payload stays small and the object serialises cleanly onto the queue.
- **Jobs** are the queued unit: `ProcessNotificationJob` delivers one notification, `SendEmailJob` sends the receipt mailable. Both run on the `notifications` queue (`HELPDESK_NOTIFICATION_QUEUE`), take three attempts with backoff, skip deactivated accounts and log their failures.
- **Failed jobs** are written to the `failed_jobs` table with the exception, so a mail outage never loses a ticket event. Inspect and replay them from the command line.

`QUEUE_CONNECTION=database` is the default in `.env.example`; the test suite runs on the `sync` connection, so events are dispatched and delivered inline. Start a worker (the `composer dev` script already runs one):

```bash
php artisan queue:work --queue=notifications,default
php artisan queue:failed      # list deliveries that gave up
php artisan queue:retry all   # replay them once the cause is fixed
php artisan queue:flush       # discard them
```

## SLA management and the scheduler

Every ticket runs two clocks from the moment it is opened:

| Clock | Starts | Stops | Stored in |
| --- | --- | --- | --- |
| Response | the ticket is opened | the first public staff reply | `response_due_at` |
| Resolution | the ticket is opened | the ticket is resolved | `due_at` |

**SLA rules** (`/settings/sla`) decide how long each clock runs. The most specific active rule wins — department plus priority, then department, then priority, then the desk default — and the priority's own targets are the fallback. Changing a ticket's priority or routing it to another department restarts both clocks from the new rules; a settled ticket keeps the deadlines it already had.

A ticket's state is recalculated from its deadlines, never trusted from the row:

| State | Meaning |
| --- | --- |
| Normal | outside the warning window |
| At risk | inside the last share of the window — a quarter by default, with a 15-minute floor |
| Breached | the deadline has passed |

`App\Support\SlaTracker` owns the calculation. `HELPDESK_SLA_AT_RISK_PERCENT` and `HELPDESK_SLA_AT_RISK_MIN_MINUTES` tune the warning window. The ticket page shows both deadlines, the state and any escalation; the queue shows a badge and can be filtered by SLA state.

**Scheduler.** `php artisan schedule:work` (or cron in production) runs `helpdesk:check-sla` every five minutes, without overlapping. The command walks the active tickets, writes the current state to `tickets.sla_status` — the snapshot the queue filter and the analytics screen read — and dispatches `SlaBreached` the first time a deadline is missed.

**Automatic escalation.** `EscalateSlaBreach` reacts to that event once per ticket: the priority moves one step up (urgent stays urgent), `escalated_at` is stamped, the change is written to the audit log, and the administrators plus the assigned agent receive a `SlaBreachedNotification` through the queued job. The deadline itself is not extended — the promise was already missed, so only the attention changes.

```bash
php artisan schedule:work          # keep the scheduler running while developing
php artisan helpdesk:check-sla     # or run one sweep by hand
```

`composer run dev` starts the scheduler alongside the server, queue worker and Vite.

An example: an urgent ticket opened at 10:00 under a 1-hour response / 4-hour resolution rule is due for an answer at 11:00 and for resolution at 14:00; it turns at risk inside the warning window and breaches at 14:00 if it is still unresolved.

## Admin dashboard and reports

The dashboard is the same screen for every role but reads only the tickets that role may see. It shows four headline cards (total, open, pending, resolved), the live counters for in-progress, unassigned, overdue and average first response, and six charts:

| Chart | What it reads |
| --- | --- |
| Tickets created over time | Created versus resolved per day for the last 14 days |
| Tickets by status | Every ticket on the desk, by status |
| Tickets by priority | The same set, by priority |
| Tickets by department | The same set, routed to each team |
| Agent performance | Open load, resolved volume and average resolution per agent |
| SLA breaches | Active tickets by SLA state, plus escalations in the period |

Every figure comes from `App\Support\ReportMetrics`, so the dashboard and the reports cannot disagree.

The **reports** (`/reports`, permission `reports.view`) are an administration screen with a shared period picker: the last 7, 30 or 90 days, or an explicit `from` / `to` range capped at a year.

| Report | Answers |
| --- | --- |
| Ticket volume | How many tickets arrived, how many were resolved, the net change and the daily average, with the created-versus-resolved chart and breakdowns by status, priority and department |
| Resolution time | Average and median time from opening to resolution, overall and per priority and department, with the share resolved inside their deadline |
| Agent performance | Assigned, open, resolved, average and median resolution, and SLA punctuality per agent |
| Department performance | Intake, live backlog and closure per department, with the same speed and punctuality figures |
| SLA compliance | Compliance and on-time counts for the period, tickets closed after their deadline, automatic escalations, the live state of the active queue, and compliance by priority and department |
| Customer activity | Tickets opened, still open and resolved per customer, the replies they sent and their last ticket |

Definitions are deliberate: **created** counts tickets opened inside the period; **resolved** counts tickets whose `resolved_at` falls inside it, whichever period they were opened in; **open now** is the live queue regardless of period; and **SLA compliance** compares each resolution to the `due_at` stored on the ticket at the time it was resolved. Tickets without a due date are left out of the percentage so they cannot flatter it.

The period defaults to the last 30 days and is carried across the report tabs, so moving from volume to compliance keeps the dates you chose.

## Theming notes

Dark mode uses a `.dark` class on `<html>` (see the `@custom-variant dark` rule in `resources/css/app.css`). The class is applied by an inline script in the layouts before first paint for both the application and guest shells, so there is no flash of the wrong theme on load.

Native controls follow the theme as well: `resources/css/app.css` sets `color-scheme: dark` on `.dark` and colours `select` options for the dark palette, so an opened dropdown stays dark with readable labels instead of rendering a white popup with pale text. Filter fields also keep their dark background while focused.

The sidebar collapse state and theme choice are stored in `localStorage` under `sidebar-collapsed` and `theme`.

## Testing

```bash
php artisan test
```

Breeze includes feature tests for authentication and profile management under `tests/Feature`.

The authorization suite lives in `tests/Feature/Authorization`: the role matrix and gates, ticket visibility and every ticket action per role, the role management screen (including revoking a permission and seeing it enforced), and route-level access plus the deactivated-account middleware.

The Livewire suite (`tests/Feature/LivewireTicketsTest.php`) covers the interactive queue (visibility, live search, filters, sorting), the search and filter events, status/priority updates, assignment and department routing, permission enforcement inside the components, and the create form with attachments.

The notification suite (`tests/Feature/TicketNotificationTest.php`) covers the event → listener → job chain for all four events: which accounts are queued a notification, that internal notes never reach the customer, the unassigned-reply fallback, the receipt email, the database payload, deactivated accounts being skipped, and the failure logging behind `failed_jobs`.

The SLA suite (`tests/Feature/SlaTest.php`) covers deadline resolution from a rule, the normal → at risk → breached progression, the response clock stopping after the first reply, the scheduled sweep escalating exactly once, settled tickets never being escalated, priority changes restarting both clocks, the queue filter and the scheduler registration.

The reporting suite (`tests/Feature/ReportsTest.php`) covers the dashboard totals and their per-role visibility, access to the reports, the period filter, the resolution average/median and compliance maths, and the agent, department, SLA and customer reports.

The conversation suite (`tests/Feature/TicketConversationTest.php`) covers public replies and internal notes, the status and first-response rules, private attachment storage, sanitised file names, rejection of disallowed/oversized/excessive uploads, download authorization (including files on internal notes), attachment deletion by the uploader and by staff, and the settled-ticket guard.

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
- **Phase 4 — Administration** (users, departments, categories, priorities, statuses, SLA rules, tags, analytics, audit log) ✅
- **Roles & authorization** (permissions, gates, policies, middleware, role management, authorization tests) ✅
- **Phase 4 — Ticket management** (creation with attachments, listing and filters, detail, assignment, status and priority changes, category selection, department routing) ✅
- **Phase 5 — Livewire ticket interface** (interactive list, search, filters, sorting, pagination, in-place status/priority/assignment updates and create form) ✅
- **Phase 6 — Replies, internal notes and attachments** (Livewire conversation, public replies, agent-only notes, validated private uploads, authorised downloads and deletion) ✅
- **Phase 7 — Notifications, events and queues** (domain events, listeners, database + email notifications, queued jobs, retries and failed jobs) ✅
- **Phase 8 — SLA management and scheduler** (response and resolution deadlines, normal/at risk/breached states, scheduled sweep, automatic escalation with notification) ✅
- **Phase 9 — Admin dashboard and reports** (live dashboard totals and charts, six date-ranged reports, shared metrics layer) ✅ (current)
- Phase 10 onward: canned responses, email ingestion, knowledge base, reporting exports.

## License

MIT.
