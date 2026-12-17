# Master JF Dual Template Import Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Import Kemen Ekraf workbooks for Analis Hukum uploaders and December database workbooks for Penyuluh Hukum uploaders from the existing Master Data JF import action.

**Architecture:** Resolve `MasterJfImportTemplate` from the user's admin accesses (or a required jabatan select for super admins and dual-access users). Reject the file unless sheet 0 headings match that template, normalize the row into the keys `MasterJfImport` already stores, and import only sheet index 0.

**Tech Stack:** Laravel, Filament, Maatwebsite Excel, PHPUnit.

## Global Constraints

- One **Import Data** action.
- Only Analis Hukum (`admin_accesses.c_role_id` 1) uses the Kemen Ekraf mapping.
- Only Penyuluh Hukum (`c_role_id` 2) uses the December mapping.
- Both jabatan, or a super admin, must choose jabatan on the form.
- Neither jabatan and not super admin hides the action.
- December instansi is `K/L/LPNK/PEMDA`. Unit kerja is `UNIT UTAMA`. Status kepegawaian is uppercased `STATUS`. Status is Aktif. Pengangkatan is null.
- `PROVINSI UNIT UTAMA` and `JABATAN CPNS` are ignored for storage and Kluster.
- Kluster uses the current instansi + unit kerja rules.
- A mismatched file imports nothing.
- Matching NIP is updated, including empty fields from the chosen template.
- No new grade aliases. No migration.

---

### Task 1: Template resolution

**Files:**
- Create: `app/Support/MasterJfImportTemplate.php`
- Create: `app/Support/MasterJfImportTemplateResolver.php`
- Test: `tests/Unit/Support/MasterJfImportTemplateResolverTest.php`

**Interfaces:**
- Produces: `MasterJfImportTemplate::AnalisHukum`, `MasterJfImportTemplate::PenyuluhHukum`
- Produces: `MasterJfImportTemplateResolver::forUser(User $user): array`
- Produces: `MasterJfImportTemplateResolver::resolve(User $user, ?string $choice): ?MasterJfImportTemplate`

- [ ] Write failing resolver tests for single AH, single PH, both, super admin, and neither.
- [ ] Run `php artisan test tests/Unit/Support/MasterJfImportTemplateResolverTest.php` and confirm failure.
- [ ] Implement the enum and resolver.
- [ ] Re-run the test and confirm pass.

### Task 2: Heading match and row normalization

**Files:**
- Modify: `app/Support/MasterJfImportTemplate.php`
- Create: `app/Support/MasterJfImportRowNormalizer.php`
- Test: `tests/Unit/Support/MasterJfImportTemplateTest.php`
- Test: `tests/Unit/Support/MasterJfImportRowNormalizerTest.php`

**Interfaces:**
- Produces: `MasterJfImportTemplate::matchesHeadings(array $headings): bool`
- Produces: `MasterJfImportTemplate::label(): string`
- Produces: `MasterJfImportRowNormalizer::normalize(MasterJfImportTemplate $template, array $row): array`

- [ ] Write failing tests for Ekraf vs December headings and for December canonical keys (`PPPk` → `PPPK`, status `Aktif`, pengangkatan null, unit utama only).
- [ ] Run those tests and confirm failure.
- [ ] Implement matching and normalization.
- [ ] Re-run and confirm pass.

### Task 3: Workbook import

**Files:**
- Create: `app/Exceptions/MasterJfImportTemplateMismatch.php`
- Create: `app/Support/MasterJfSpreadsheetHeadings.php`
- Create: `app/Imports/MasterJfWorkbookImport.php`
- Create: `app/Support/MasterJfWorkbookImporter.php`
- Modify: `app/Imports/MasterJfImport.php`
- Test: `tests/Feature/MasterJfDecemberImportTest.php`

**Interfaces:**
- Consumes: template, `matchesHeadings`, `normalize`
- Produces: `MasterJfWorkbookImporter::import(string $path, MasterJfImportTemplate $template): void`

- [ ] Write failing tests: December row persistence, ignored provinsi unit utama, pengangkatan cleared, first sheet only, mismatched headings import nothing.
- [ ] Run `php artisan test tests/Feature/MasterJfDecemberImportTest.php tests/Feature/MasterJfModelTest.php` and confirm the new tests fail.
- [ ] Normalize inside `MasterJfImport::model()` after the empty-row check. Import sheet index 0 only. Check headings before `Excel::import`.
- [ ] Re-run and confirm pass, including existing Ekraf import tests.

### Task 4: Import action

**Files:**
- Modify: `app/Filament/Resources/MasterJfResource.php`
- Test: `tests/Feature/Filament/MasterJfImportActionTest.php`

- [ ] Write a failing test that hides import without AH/PH access and shows it for a single jabatan and for super admin.
- [ ] Show a required jabatan select only when `forUser()` returns more than one template.
- [ ] Call `MasterJfWorkbookImporter::import()` with `resolve()`.
- [ ] Re-run the new tests and `tests/Feature/MasterJfModelTest.php`.
