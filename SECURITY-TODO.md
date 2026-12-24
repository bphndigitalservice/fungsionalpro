# Security TODO

Updated after Laravel 13 upgrade and Phases 1–3 hardening/bug-fix passes.

## Resolved (Phases 1–3)

- [x] **Removed global `Model::unguard()`** from `app/Providers/AppServiceProvider.php`; server-side status fields use `forceFill()`, and `RegProvince`/`RegRegency` declare explicit `$fillable`.
- [x] **Implemented `ClientActivityPolicy`** + added shared `ChecksClientRecordAccess` ownership/scope checks across the 6 client-owned sub-resource policies (`ClientActivityPolicy`, `ClientCompetencePolicy`, `ClientDossierPolicy`, `ClientEducationPolicy`, `ClientGradePolicy`, `ClientPositionPolicy`).
- [x] **Fixed `MasterJfPolicy`** — removed `Client` from `create()`, removed `null === null` bypass in `update()`, and scoped `view`/`update`/`delete` against `admin_accesses`.
- [x] **Fixed `UserPolicy`, `UserResource`, `AdminAccessResource`, `VerifierAccessResource`, and `RequiresSuperAdminForClientMenu`** — prevented non-SuperAdmins from modifying SuperAdmins or assigning `super_admin`, gated `InviteAction`, and added missing `canView`/`canCreate`/`canEdit`/`canDelete`/`canDeleteAny` overrides.
- [x] **Added server-side authorization & atomic `lockForUpdate()` state guards to verification actions** (`VerifyPointSubmissionAction`, `ViewClientActivityAction`, `ViewClientIdentityAction`) and deleted dead `AcceptClientIdentityAction`/`RejectClientIdentityAction`.
- [x] **Fixed infinite Angka Kredit double-crediting & `ClientPointEdit` IDOR** — enforced `ShouldRevise` status and strict ownership (rejecting `client === null`) under lock; made `ClientPointSubmission::accept()/reject()` and `PointEventSubscriber::handlePointAccepted()` atomic/idempotent.
- [x] **Fixed `MasterJfImport` cross-role overwrite** — rejected rows whose `jabatan` conflicts with the selected template and refused overwriting NIPs registered under another `c_role_id`.
- [x] **Removed unauthenticated email disclosure on `/register`** NIP lookup.
- [x] **Fixed `User` invite fatal crashes & `Model::getForeignKey()` override** — deleted dead `InteractWithClientData`, fixed `Notification`/`URL` imports, and corrected `config/filament-invite.php` reset route.
- [x] **Eliminated Octane cross-request static state leaks** (`ClientProfilePage`, `BaseClientProfilePage`, `Client::current()`, `MasterJfAgencyResolver`) and enabled `permission.register_octane_reset_listener`.
- [x] **Fixed Laravel 13 cache serialization & API rate-limit order** — set `cache.serializable_classes => false`, swapped `routes/api.php` to `['throttle:60,1', 'verify.api.key']`, and replaced `env('TRUSTED_PROXY')` in `bootstrap/app.php` with `config:cache`-safe `App\Http\Middleware\TrustProxies`.
- [x] **Fixed Banner stored XSS** — sanitized `$banner->content` via `\HTMLPurifier`, validated inline CSS colors, and removed `console.log`.
- [x] **Fixed `ClientActivity` / Exporter `Acceptance` enum truthiness bug** and removed `Client::current()` dependencies from admin/worker paths.
- [x] **Fixed `ClientProfilePage` & `BaseClientProfilePage`** `canAny()`, `use Throwable;`, null-safe `identity?->attributesToArray()`, and `saveDraft()` authorization.
- [x] **Fixed `Verified::Rejected` PostgreSQL state machine**, missing `master_jf.province_id` / `client_grades.client_id` / `client_positions.client_id` migrations, and 7 broken Eloquent relations.
- [x] **Fixed `Livewire` `$record` persistence & authorization** (`ClientActivityTable`, `ClientCompetenceInfolist`, `ClientEducationInfolist`).
- [x] **Fixed `Deploy` command, Docker healthcheck (`/up` + supervisor names), `php-ini-restrictions.ini` `disable_functions` parity, and `Dockerfile` `libfbclient` / `chmod`**.
- [x] **Pinned `resend/resend-laravel` to `^1.4`** (removed wildcard `*`).
- [x] **Deleted orphaned `ActivityReportPolicy`**, dead events/traits/views/mailables, and tracked root junk files.

## Remaining Follow-Ups

- [ ] **Review `composer audit` advisories** — Composer reported 106 advisories affecting 30 packages during the Laravel 13 upgrade; prioritize direct/exposed dependencies and plan minor/major bumps (e.g., Filament 3 → 4 when ready).
- [ ] **Add `Content-Security-Policy` header** in `app/Http/Middleware/SetSecurityHeaders.php` (test carefully with Filament/Livewire/Alpine inline scripts).
- [ ] **Restrict `config/cors.php` `allowed_origins`** to explicit application domains in production instead of `['*']`.
- [ ] **Add upload MIME/size rules** in `config/livewire.php` (`temporary_file_upload.rules`) and remove `'svg'` from `preview_mimes`.
- [ ] **Add `client_education` resource `getEloquentQuery()` scoping** (currently scoped in `ListClientEducation::getTableQuery()`).
- [ ] **Add `SoftDeletes` trait** (or drop unused `deleted_at` columns) on `Client`, `ClientPointSubmission`, `ClientPointSubmissionBag`, and `ClientDossier`.
- [ ] **Enable `SESSION_ENCRYPT=true`** in production environment configuration if sessions store sensitive attributes.
- [ ] **Add `DB::transaction()` / `->disk('s3')` / chunking polish**: add `WithChunkReading` + row-1 `IReadFilter` to `MasterJfImport` and move `MasterJfAggregateService::aggregate()` from full-table PHP hydration to SQL `GROUP BY` as dataset size grows.
- [ ] **Decompose duplicated Filament stacks** (optional future refactor): unify `ClientProfilePage` / `BaseClientProfilePage`, `ClientActivityResource` / `ActivityReportResource`, `ClientPointCreate` / `ClientPointEdit`, and `BaseVerificationAction`.
