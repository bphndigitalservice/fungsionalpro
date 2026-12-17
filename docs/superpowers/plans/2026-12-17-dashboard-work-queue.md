# Dashboard work queue implementation plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Show a client checklist and staff queue counts on the dashboard, using the same waiting queries as the verification pages.

**Architecture:** `VerifierWaitingQueue` owns verifier-scoped new-tab queries. `DashboardWorkQueue` turns those queries and the signed-in user's own records into `WorkQueueItem` lists. Two Filament widgets render them above the existing angka kredit total and role chart.

**Tech Stack:** Laravel 12, Filament 3, PHPUnit, SQLite in-memory tests.

## Global Constraints

- Client rows appear only when that step still needs the person.
- Staff cards appear only when `canAccess()` or `canViewAny()` is true, including when the count is 0.
- Counts use the existing New-tab filters and `VerifierAccess` join, with PostgreSQL `distinct('client_point_submissions.id')`.
- No cache.
- Empty client checklist copy is `Tidak ada tindakan yang menunggu.`
- UKOM follows the user's latest application by `updated_at`.
- Old `ProfileCompletionWidget` is removed.
- Widget permissions: `widget_ClientNextStepsWidget` for Client and Calon JF; `widget_StaffQueueOverviewWidget` for Verifikator, Admin, Admin Instansi, and Super Admin.

---

### Task 1: Waiting queries and client checklist

**Files:**
- Create: `app/Dashboard/WorkQueueItem.php`
- Create: `app/Dashboard/VerifierWaitingQueue.php`
- Create: `app/Dashboard/DashboardWorkQueue.php`
- Modify: `app/Models/Client.php`
- Test: `tests/Feature/Dashboard/DashboardWorkQueueTest.php`

- [ ] Write failing service tests for checklist rows, UKOM, and verifier scope
- [ ] Implement the query classes and fix `hasLatestEducation()`
- [ ] Run `php artisan test --filter=DashboardWorkQueueTest`

### Task 2: Wire verification pages and dashboard widgets

**Files:**
- Modify: the three verification workspace pages
- Create: `app/Filament/Widgets/ClientNextStepsWidget.php`
- Create: `app/Filament/Widgets/StaffQueueOverviewWidget.php`
- Create: `resources/views/filament/widgets/client-next-steps.blade.php`
- Modify: `app/Filament/Pages/Dashboard.php`
- Delete: `ProfileCompletionWidget` and its blade view
- Modify: `database/seeders/RolePermissionSeeder.php`
- Create: permission migration

- [ ] Point page badges and New tabs at `VerifierWaitingQueue`
- [ ] Render widgets and grant permissions
- [ ] Dashboard test: checklist above angka kredit, old profile widget gone
- [ ] Run `php artisan test --filter=DashboardWorkQueueTest`
