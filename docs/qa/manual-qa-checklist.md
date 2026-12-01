# FungsionalPro — Manual QA Checklist

**Purpose:** Whole-project manual test checklist for human QA.  
**How to use:** Work parts in order (recommended). Tick `[x]` when pass; note fail in **Notes**. Record role + account used per section.

**Recommended order:** 1 → 6 → 2 → 3 → 4 → 5 → 7 → 8

**Roles to prepare (minimum):**
- [ ] SuperAdmin
- [ ] Admin (instansi pembina)
- [ ] Admin Instansi (scoped to one agency + jabatan)
- [ ] Verifier (regional and/or BPHN if used)
- [ ] Client — Unverified identity
- [ ] Client — Verified identity
- [ ] Calon JF (no Client)

**Environment:** _______________ (local / staging)  
**Build / date:** _______________  
**Tester:** _______________

---

## Part 1 — Auth, onboarding & dashboard

| ID | Check | Result | Notes |
|----|--------|--------|-------|
| 1.1 | Login with unknown email → error under email: **Email tidak ditemukan.** | [ ] Pass [ ] Fail | |
| 1.2 | Login with known email + wrong password → error under password: **Password yang Anda masukkan salah.** | [ ] Pass [ ] Fail | |
| 1.3 | Login succeeds for Client / Admin / Verifier / SuperAdmin | [ ] Pass [ ] Fail | |
| 1.4 | Register AH or PH → User + Client created | [ ] Pass [ ] Fail | |
| 1.5 | Register “Bukan keduanya” → User + Calon JF, **no** Client | [ ] Pass [ ] Fail | |
| 1.6 | Register with NIP that already exists on Client or Calon JF → rejected | [ ] Pass [ ] Fail | |
| 1.7 | User exists but cannot access panel → generic deny (not “wrong password”) | [ ] Pass [ ] Fail | |
| 1.8 | Email verification flow works (if enabled in env) | [ ] Pass [ ] Fail [ ] N/A | |
| 1.9 | Password reset request + set new password works | [ ] Pass [ ] Fail [ ] N/A | |
| 1.10 | After login, dashboard loads without error for each role | [ ] Pass [ ] Fail | |

**Part 1 sign-off:** [ ] Done — Date: _______

---

## Part 2 — Profil Saya & verification gates

| ID | Check | Result | Notes |
|----|--------|--------|-------|
| 2.1 | Unverified Client: Identitas reachable; Kegiatan / Diklat / Pendidikan / AK menus locked or blocked | [ ] Pass [ ] Fail | |
| 2.2 | Verified Client: those menus are reachable | [ ] Pass [ ] Fail | |
| 2.3 | Rejected identity: gated menus still blocked | [ ] Pass [ ] Fail | |
| 2.4 | Client can open Identitas and save/update required fields | [ ] Pass [ ] Fail | |
| 2.5 | Verified Client: Riwayat Kegiatan / Diklat / Pendidikan open and list loads | [ ] Pass [ ] Fail | |
| 2.6 | Calon JF: Identitas (and client-only profile) hidden; panel still accessible | [ ] Pass [ ] Fail | |
| 2.7 | SuperAdmin-only profile extras (if shown): Informasi Dasar / Jabatan / Golongan / Pendukung load | [ ] Pass [ ] Fail [ ] N/A | |

**Part 2 sign-off:** [ ] Done — Date: _______

---

## Part 3 — Kegiatan

| ID | Check | Result | Notes |
|----|--------|--------|-------|
| 3.1 | Verified Client can create and submit kegiatan | [ ] Pass [ ] Fail | |
| 3.2 | Verifier Verifikasi Pelaporan Kegiatan: only in-scope clients (per Akses Verifikator) | [ ] Pass [ ] Fail | |
| 3.3 | Tabs **All / New / Processed**; New = belum diproses; default sensible | [ ] Pass [ ] Fail | |
| 3.4 | Accept kegiatan → status updated; client gets in-app notice (if enabled) | [ ] Pass [ ] Fail | |
| 3.5 | Reject kegiatan with note → status rejected; note visible/tooltip | [ ] Pass [ ] Fail | |
| 3.6 | Admin **Pelaporan Kegiatan** (Manajemen JF): list loads; filters/export if present | [ ] Pass [ ] Fail | |
| 3.7 | Verifier from another region/jabatan cannot see out-of-scope rows | [ ] Pass [ ] Fail | |

**Part 3 sign-off:** [ ] Done — Date: _______

---

## Part 4 — Angka Kredit

| ID | Check | Result | Notes |
|----|--------|--------|-------|
| 4.1 | Unverified Client cannot use AK menus | [ ] Pass [ ] Fail | |
| 4.2 | Verified Client can create / submit pelaporan AK | [ ] Pass [ ] Fail | |
| 4.3 | Verifikasi Pelaporan AK: New / Processed tabs work | [ ] Pass [ ] Fail | |
| 4.4 | Verifier accept / reject / minta perbaikan as designed | [ ] Pass [ ] Fail | |
| 4.5 | Client can open perbaikan flow when revision required | [ ] Pass [ ] Fail | |
| 4.6 | Verifier only sees submissions in their Akses Verifikator scope | [ ] Pass [ ] Fail | |
| 4.7 | SuperAdmin Rule-set (submission bag) open/CRUD smoke | [ ] Pass [ ] Fail [ ] N/A | |

**Part 4 sign-off:** [ ] Done — Date: _______

---

## Part 5 — Ukom (end-to-end)

### 5A — Applicant

| ID | Check | Result | Notes |
|----|--------|--------|-------|
| 5A.1 | Calon JF can open Pengajuan Ukom and submit | [ ] Pass [ ] Fail | |
| 5A.2 | Verified Client can submit; unverified Client blocked with notice | [ ] Pass [ ] Fail | |
| 5A.3 | Document pack correct; optional/BKN fields behave as designed | [ ] Pass [ ] Fail | |
| 5A.4 | Only one open pengajuan; after reject/accept can apply again | [ ] Pass [ ] Fail | |
| 5A.5 | Riwayat shows progress / decision columns | [ ] Pass [ ] Fail | |

### 5B — Admin Instansi

| ID | Check | Result | Notes |
|----|--------|--------|-------|
| 5B.1 | Sees only applications in AdminAccess agency + jabatan | [ ] Pass [ ] Fail | |
| 5B.2 | Tabs: New = menunggu verifikasi instansi; after Teruskan → Processed | [ ] Pass [ ] Fail | |
| 5B.3 | Teruskan → status menunggu pembina; Tolak requires alasan | [ ] Pass [ ] Fail | |
| 5B.4 | Status filter **includes** “Menunggu verifikasi instansi” | [ ] Pass [ ] Fail | |

### 5C — Admin Pembina

| ID | Check | Result | Notes |
|----|--------|--------|-------|
| 5C.1 | Cannot see `pending_instansi` or instansi-only rejected | [ ] Pass [ ] Fail | |
| 5C.2 | Sees forwarded (`pending_admin`) + finished (accepted / pembina-rejected) | [ ] Pass [ ] Fail | |
| 5C.3 | Tabs New / Processed / All behave correctly | [ ] Pass [ ] Fail | |
| 5C.4 | Terima / Tolak only on pending pembina; accept does **not** create Client | [ ] Pass [ ] Fail | |
| 5C.5 | Status filter **excludes** “Menunggu verifikasi instansi” | [ ] Pass [ ] Fail | |

### 5D — SuperAdmin, filters, export, columns

| ID | Check | Result | Notes |
|----|--------|--------|-------|
| 5D.1 | SuperAdmin sees all non-draft including pending instansi | [ ] Pass [ ] Fail | |
| 5D.2 | Dual-role admin + admin-instansi behaves as pembina | [ ] Pass [ ] Fail | |
| 5D.3 | Filter Tingkat Instansi → Instansi cascading works | [ ] Pass [ ] Fail | |
| 5D.4 | Status filter narrows list | [ ] Pass [ ] Fail | |
| 5D.5 | Export: with New tab active, export still includes processed rows that match filters | [ ] Pass [ ] Fail | |
| 5D.6 | Export: with status/agency filters set, export respects those filters | [ ] Pass [ ] Fail | |
| 5D.7 | Pembina export never includes undelivered rows | [ ] Pass [ ] Fail | |
| 5D.8 | Columns **Diterima/Ditolak pada (Instansi)** and **(Instansi pembina)** show correct values | [ ] Pass [ ] Fail | |
| 5D.9 | View detail + berkas open | [ ] Pass [ ] Fail | |
| 5D.10 | Applicant notified on forward / accept / reject | [ ] Pass [ ] Fail | |

**Part 5 sign-off:** [ ] Done — Date: _______

---

## Part 6 — Access control (Admin + Verifier)

| ID | Check | Result | Notes |
|----|--------|--------|-------|
| 6.1 | SuperAdmin can assign Akses Admin (jabatan ± region) | [ ] Pass [ ] Fail | |
| 6.2 | Admin Instansi without matching region/jabatan sees empty / blocked data | [ ] Pass [ ] Fail | |
| 6.3 | Admin (global jabatan) sees expected agencies for that jabatan | [ ] Pass [ ] Fail | |
| 6.4 | Akses Verifikator: BPHN global vs regional behaves as designed | [ ] Pass [ ] Fail | |
| 6.5 | Verifier without access sees empty verification lists | [ ] Pass [ ] Fail | |
| 6.6 | Dual-role rules match product rules (admin wins where specified) | [ ] Pass [ ] Fail | |
| 6.7 | SuperAdmin unrestricted on Master JF / Clients / Verifikasi | [ ] Pass [ ] Fail | |

**Part 6 sign-off:** [ ] Done — Date: _______

---

## Part 7 — Manajemen JF & Master Data JF

| ID | Check | Result | Notes |
|----|--------|--------|-------|
| 7.1 | Master Data JF list loads; main filters work (status, jabatan, instansi/cluster, etc.) | [ ] Pass [ ] Fail | |
| 7.2 | Stats widgets follow current filters | [ ] Pass [ ] Fail | |
| 7.3 | Edit Master JF (and import if used) succeeds without corrupting agency | [ ] Pass [ ] Fail | |
| 7.4 | Pejabat Fungsional list respects AdminAccess scope | [ ] Pass [ ] Fail | |
| 7.5 | View/edit Client (Pejabat Fungsional) smoke | [ ] Pass [ ] Fail | |
| 7.6 | Export Pejabat Fungsional respects filters/scope | [ ] Pass [ ] Fail | |
| 7.7 | Register NIP lookup / match against Master JF behaves correctly | [ ] Pass [ ] Fail | |

**Part 7 sign-off:** [ ] Done — Date: _______

---

## Part 8 — System admin, referensi & public API

| ID | Check | Result | Notes |
|----|--------|--------|-------|
| 8.1 | Users: create/edit with Client role syncs Client as designed | [ ] Pass [ ] Fail | |
| 8.2 | Role without permission cannot open restricted menu | [ ] Pass [ ] Fail | |
| 8.3 | Referensi smoke: Provinsi / Kab-Kota / Kementerian / Pangkat open | [ ] Pass [ ] Fail | |
| 8.4 | Jabatan Fungsional (CRole) list/edit smoke | [ ] Pass [ ] Fail | |
| 8.5 | API without key / wrong key → rejected | [ ] Pass [ ] Fail | |
| 8.6 | API with valid key: Master JF, CRole, levels, provinces, regencies, departments, grades return 200 | [ ] Pass [ ] Fail | |
| 8.7 | Document types / Banner (if used) SuperAdmin smoke | [ ] Pass [ ] Fail [ ] N/A | |

**Part 8 sign-off:** [ ] Done — Date: _______

---

## Final sign-off

| Item | Status |
|------|--------|
| All Must checks for this release | [ ] Pass [ ] Fail with known issues |
| Blocking defects logged | [ ] Yes [ ] None |
| Ready for release / next env | [ ] Yes [ ] No |

**Overall notes:**

```
(paste summary / blockers here)
```

**Tester signature:** _______________ **Date:** _______________
