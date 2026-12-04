# Helpdesk Pro

A helpdesk and support-ticket application built with Laravel 12, Livewire 3, Alpine.js and Tailwind CSS 4.

This repository currently contains **Phase 1 — Project Foundation & UI**: the application skeleton, authentication, and the responsive application shell.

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
php artisan migrate

npm run build
php artisan serve
```

For local development with hot reloading (server, queue, logs and Vite together):

```bash
composer run dev
```

The application is then available at <http://127.0.0.1:8000>. Register an account at `/register` and sign in at `/login`.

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

## Theming notes

Dark mode uses a `.dark` class on `<html>` (see the `@custom-variant dark` rule in `resources/css/app.css`). The class is applied by an inline script in the layouts before first paint for both the application and guest shells, so there is no flash of the wrong theme on load.

The sidebar collapse state and theme choice are stored in `localStorage` under `sidebar-collapsed` and `theme`.

## Testing

```bash
php artisan test
```

Breeze includes feature tests for authentication and profile management under `tests/Feature`.

## Roadmap

- **Phase 1 — Project foundation & UI** ✅ (current)
- Phase 2 onward: ticketing domain (tickets, categories, priorities, assignments), notifications, reporting.

## License

MIT.
