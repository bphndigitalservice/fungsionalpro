# Dashboard work queue

**Date:** 2026-12-17
**Status:** Approved for implementation

## Goal

The home page tells each person what to do next. A client or Calon JF gets a checklist of their own open steps. A verifikator or admin gets counts for the queues they can already open. The angka kredit total and the role chart stay underneath.

## Decisions

| Topic | Decision |
|---|---|
| Approach | `DashboardWorkQueue` builds items. Two widgets render them |
| Existing angka kredit total | Stays, below the queue |
| Existing role chart | Stays, below the queue |
| Old profile checklist | Removed from the dashboard and deleted |
| Client rows | Only steps that still need the person |
| Staff cards | Shown even when the count is 0 |
| Scope | Same "new" query the destination page already badges |
| Cache | None. Counts run when the dashboard loads |
| Profile field score | Out of scope. Pendidikan is the only profile gap detected |
| Tab deep link | None. Verification pages already open on the New tab |

## Client checklist

`ClientNextStepsWidget` is full width. It is registered for a user with the Client role or an active Calon JF, including when the list is empty. An empty list renders: **Tidak Ada Tindakan Yang Menunggu.**

Rows, in this order. A row is omitted when its condition is false.

| Key | Shown when | Label | Detail | Link | Color |
|---|---|---|---|---|---|
| `profile-draft` | The user has a client and `is_profile_draft` is true | Selesaikan Dan Kirim Profil | `v_client_notes.verifier_notes` when that note is filled. Otherwise no detail | `ClientProfilePage` | warning |
| `identity-rejected` | Client exists, profile is not a draft, `is_verified` is Rejected | Identitas Ditolak | `verifier_notes` when filled | `ClientProfilePage` | danger |
| `identity-waiting` | Client exists, profile is not a draft, `is_verified` is Unverified | Identitas Menunggu Verifikasi | `verifier_notes` when filled | `ClientProfilePage` | info |
| `education-missing` | `ClientMenuAccess::clientMayAccessVerifiedClientMenuItem()` is true and `hasLatestEducation()` is false | Pendidikan Terakhir Belum Diisi | None | `ClientEducationResource` index | warning |
| `ak-revise` | The same menu helper is true, and this client has at least one `ClientPointSubmission` with status ShouldRevise | Angka Kredit Perlu Perbaikan | None. The count is the badge | `ClientPointList` | warning |
| `kegiatan-rejected` | The same menu helper is true, and this client has at least one `ClientActivity` with `is_verified` Reject | Kegiatan Ditolak | None. The count is the badge | `ClientActivityResource` index | danger |
| `ukom` | The user has an actionable UKOM application | Pengajuan Ukom | Title-cased status | Draft → `PengajuanUkomPage`. Any other actionable status → `RiwayatPengajuanUkomPage` | Draft warning, Rejected danger, pending info |

A draft profile produces `profile-draft` only. It does not also produce `identity-rejected` or `identity-waiting`. The draft detail still includes `verifier_notes` when one exists.

UKOM uses the user's single latest `ukom_applications` row, by `updated_at`, whatever its status. That row is shown when its status is Draft, PendingInstansi, PendingAdmin, or Rejected. Accepted produces no row, including when an older rejection still exists.

A Calon JF has no client, so only `ukom` can appear. The menu helper is false for that user, which also hides pendidikan, angka kredit, and kegiatan.

Penyuluh Hukum who skip identitas verification follow `clientMayAccessVerifiedClientMenuItem()`. Those menus can appear while identitas is still unverified. The checklist does not add a photo check. A destination page keeps its own photo gate. The dashboard's existing "verify identity" notice stays as it is.

## Staff counts

`StaffQueueOverviewWidget` is a stats overview, full width, under the checklist. A card is included only when that user can open the destination. The widget is omitted when that produces no cards, so admin regional and admin pusat keep the role chart and gain a card only if they can open one of these pages.

| Key | Page gate | Count | Label | Link |
|---|---|---|---|---|
| `identity-new` | `ClientIdentityVerificationWorkspace::canAccess()` | New identitas query | Verifikasi Identitas Menunggu | That page |
| `kegiatan-new` | `ClientActivityVerificationWorkspace::canAccess()` | New kegiatan query | Verifikasi Kegiatan Menunggu | That page |
| `ak-new` | `PointSubmissionVerificationWorkspace::canAccess()` | New angka kredit query | Verifikasi Angka Kredit Menunggu | That page |
| `ukom-new` | `UkomApplicationResource::canViewAny()` | `scopedQuery()` plus `applyNewTabFilter()` | Verifikasi UKOM Menunggu | UKOM list |

A count of 0 uses color gray. A count above 0 uses color warning. This feature does not grant the kegiatan verification page to roles that do not already have it. A verifikator without that permission gets no kegiatan card.

A user who is both a client and a verifikator sees the checklist first, then the counts, then the existing widgets.

## Queries

`VerifierWaitingQueue` owns the verifier-scoped queries. The three verification pages call it for the table base, the New-tab filter, and the New-tab badge. The dashboard count calls the same New query and uses `count()`.

Each base query keeps today's `VerifierAccess` join (`joinClientAgencyMatch` on the current user's access rows) and today's distinct handling. Angka kredit keeps `distinct('client_point_submissions.id')` on PostgreSQL.

New filters, unchanged:

- Identitas: `is_profile_draft` is false, `is_verified` is Unverified, and the client has no `v_client_notes.verifier_notes`.
- Kegiatan: `client_activities.is_verified` is null.
- Angka kredit: `client_point_submissions.status` is Submitted.
- UKOM: `UkomApplicationAccess::scopedQuery()` then `applyNewTabFilter()`. Super admin counts both waiting statuses. Admin instansi counts PendingInstansi inside admin access. Admin pembina counts PendingAdmin.

`DashboardWorkQueue` does not render and does not cache. `clientSteps(User)` and `staffCounts(User)` return a list of `WorkQueueItem` (`key`, `label`, `detail`, `count`, `url`, `color`). Client rows that have no number use a null count. URLs come from the destination's `getUrl()`.

A missing client, a missing note, or an empty verifier-access set does not throw. The checklist skips rows that do not apply. A verifier who can open a page and has no matching access rows still gets that card with count 0. Database errors propagate as normal page errors.

## Dashboard order

1. `ClientNextStepsWidget`
2. `StaffQueueOverviewWidget`
3. `PointOverview` for a client, as today
4. `ClientsByRoleChart` for staff, as today

`ProfileCompletionWidget` is removed from `Dashboard::getWidgets()`. Delete `app/Livewire/ProfileCompletionWidget.php` and `resources/views/livewire/profile-completion-widget.blade.php`.

## Permissions

Both widgets use `HasWidgetShield`, same as `PointOverview`.

| Permission | Roles |
|---|---|
| `widget_ClientNextStepsWidget` | Client, Calon JF |
| `widget_StaffQueueOverviewWidget` | Verifikator, Admin, Admin Instansi, Super Admin |

`RolePermissionSeeder` grants those permissions in the matching role lists. Admin Instansi has no permission list today, so `run()` also grants the staff widget to that role. A migration creates the permissions if missing and grants them to those roles on existing databases. The migration does not revoke anything.

Widget `canView()` still requires the shield permission. The client widget also requires the Client role or an active Calon JF, and it does not require a non-empty list. The staff widget also requires a non-empty `staffCounts()`.

## Testing

PHPUnit, service first:

- Draft profile → `profile-draft` only. A filled `verifier_notes` is the detail.
- Rejected identity, not a draft → `identity-rejected` with the note.
- Submitted unverified identity → `identity-waiting`.
- Verified client with no pendidikan → `education-missing`.
- Unverified Analis Hukum does not get pendidikan, angka kredit, or kegiatan.
- Unverified Penyuluh Hukum who skips the gate does get those rows when the data matches.
- ShouldRevise submissions → `ak-revise` with the count. Verified submissions do not.
- Rejected kegiatan → `kegiatan-rejected` with the count.
- UKOM draft, pending instansi, pending pembina, and rejected each produce `ukom` with the status detail and the correct page URL when that row is the latest. Accepted does not. An older rejection hidden behind a later accepted application does not appear. A later draft replaces an older rejection.
- Calon JF with a UKOM application gets only that row. Calon JF with none gets an empty list.
- Verifier count includes in-scope Submitted angka kredit and excludes another instansi. Zero in-scope rows still return the card when `canAccess()` is true.
- The same New query is what the angka kredit page badge counts.
- Admin instansi UKOM count is PendingInstansi in their admin access. Admin pembina count is PendingAdmin. Super admin counts both waiting statuses.
- A user who cannot open a page gets no card for it.
- Dashboard render: a client sees the checklist above the angka kredit total and does not see the old profile widget.

## Out of scope

- Email or reminders
- A field-by-field data pribadi score
- Replacing the angka kredit total or the role chart
- Changing who may open a verification page
- Caching, assignment, or bulk actions
- Linking to a specific tab with a query parameter
