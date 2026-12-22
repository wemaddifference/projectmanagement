# ProjectHub — Zoho Projects–style project management on Laravel

Multi-tenant project management built with Laravel 13 / PHP 8.3. SQLite by default, **no npm build step** (plain CSS + vanilla JS).

## Quick start

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Open http://127.0.0.1:8000 and sign in with a demo account (password `password`):

| Role | Email |
|---|---|
| Administrator | admin@example.com |
| Project manager | priya@example.com |
| Employees | sam@example.com, lee@example.com, jo@example.com |
| Client (limited view) | client@example.com |

Tests: `php artisan test` · Reminders: `php artisan projecthub:remind` (scheduled daily 08:00 via `php artisan schedule:work`).

## Features

| Area | What you get |
|---|---|
| Portals & roles | Company portal per sign-up; admin / manager / employee / client roles; per-project manager / member / client roles |
| Projects | Groups, templates, clone with date shifting, archive, custom task statuses (drag to reorder), budget & rate |
| Tasks | Task lists, subtasks, owners, priority, tags, estimates, recurrence, dependencies (cycle-safe, blocks completion), bulk actions, duplicate |
| Views | List, Kanban board (drag & drop), Gantt chart (drag/resize bars, dependency arrows), calendar, My Work |
| Milestones | Internal/external flag, progress, task-list linking |
| Bugs | Severity, status, classification, reproducibility, module, assignee, comments & files |
| Time | Manual logs (`1:30`, `1.5`, `90m`, `2h 15m`), running timer, weekly timesheets, approvals |
| Billing | Expenses, invoices generated from approved billable time + expenses |
| Collaboration | Comments, attachments, forums, wiki pages, documents with versions & folders, events, notifications, activity feed, global search |
| Reports | Project & portal reports (workload, time, bugs), CSV export (formula-injection safe) |
| CRM | Leads (CSV import/export, rating, source), contacts, accounts, deals with a drag-and-drop pipeline and weighted forecast, activities (tasks, calls, meetings, emails, notes), lead to account + contact + deal conversion, won deal to project hand-off, configurable stages, CRM dashboard, global search |
| Clients | See only "external" milestones/lists; no time, billing, bugs, documents, reports or CRM |

## Layout

`app/Models`, `app/Http/Controllers`, `app/Services` (TaskService, ProjectCloner), `routes/web.php`, `resources/views`, `public/css/app.css`, `public/js/app.js`, `database/seeders/DatabaseSeeder.php`, `tests/Feature`.

## Not included

CRM e-mail sync/campaigns, quotes, real-time chat, e-mail delivery (notifications are in-app), SSO/2FA, and a native mobile app.

## Online demo (no local install)

1. Create a free account at https://render.com and click **New → Blueprint**.
2. Connect this GitHub repository and pick the branch that contains `render.yaml`.
3. Render builds the Dockerfile and gives you a public `https://….onrender.com` URL. Sign in with `admin@example.com` / `password`.

The demo resets its sample data on every restart (the free plan has no persistent disk) and sleeps after inactivity, so the first load can take about a minute.

## Mobile apps (iOS & Android)

- **Install as an app, no store needed:** the site is a PWA. On iPhone use Safari → Share → *Add to Home Screen*; on Android use Chrome → *Install app*. It runs full-screen, has a bottom tab bar and touch-friendly boards, and shows an offline notice without a connection.
- **Native iOS/Android projects for the app stores:** see [`mobile/README.md`](mobile/README.md) (Capacitor shell that loads your hosted site; the Android project is already generated).
