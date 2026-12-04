# Helpdesk Pro

A helpdesk and support-ticket application built with Laravel 12, Livewire 3, Alpine.js and Tailwind CSS 4.

This repository currently contains **Phase 1 — Project Foundation & UI** (application skeleton, authentication, responsive shell) and **Phase 2 — Database Architecture** (schema, models, relationships, factories and seeders).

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

The application is then available at <http://127.0.0.1:8000>. Register an account at `/register` and sign in at `/login`.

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
| Pages | Landing page, dashboard, profile |

## Project structure

```
app/
  Http/Controllers/Auth/     # Breeze authentication controllers
  Livewire/                  # Login form + logout action
  View/Components/           # AppLayout / GuestLayout component classes
resources/
  css/app.css                # Tailwind entry point, dark variant, fonts
  js/                        # Vite entry (Alpine ships with Livewire)
  views/
    layouts/app.blade.php    # Application shell
    layouts/guest.blade.php  # Authentication shell
    layouts/partials/        # Sidebar and topbar partials
    components/              # Blade UI components (Breeze + nav-icon)
    livewire/                # Volt auth and profile components
routes/
  web.php                    # Dashboard, profile, logout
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

Relationships:

- `User` → `role`, `department`, `tickets` (opened), `assignedTickets`, `replies`, `ticketAssignments`, `attachments`
- `Department` → `users`, `categories`, `tickets`
- `Category` → `department`, `tickets`
- `Ticket` → `requester`, `agent`, `department`, `category`, `replies`, `latestReply`, `attachments`, `statusHistories`, `assignments`

Statuses and priorities are PHP backed enums (`App\Enums\TicketStatus`, `App\Enums\TicketPriority`) cast on the model, so the stored values stay readable while the code gets type safety. Ticket references (`HD-000123`) are generated automatically from the primary key.

Foreign keys default to `nullOnDelete` for soft references (department, category, agent) and `cascadeOnDelete` for data that cannot exist without its ticket. Composite indexes cover the common board/report filters (`status` + `priority`, `assigned_to` + `status`, `user_id` + `status`, `created_at`).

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

`RoleSeeder`, `DepartmentSeeder` and `CategorySeeder` are idempotent. `HelpdeskSeeder` adds an admin, five agents, fourteen requesters and sixty tickets spread across statuses, priorities and the last two months — each with replies, attachments, status history, assignments and notifications. It skips itself if tickets already exist.

## Roadmap

- **Phase 1 — Project foundation & UI** ✅
- **Phase 2 — Database architecture** ✅ (current)
- Phase 3 onward: ticket CRUD screens, filtering, assignment workflow, notifications UI, reporting.

## License

MIT.
