# Master JF Dual Template Import

**Date:** 2026-12-17
**Status:** Approved for planning
**Resource:** `MasterJfResource` import action / `MasterJfImport`

## Goal

Let Master Data JF import two Excel templates from the same **Import Data** action. The uploader's jabatan chooses the template. Analis Hukum uses the Kemen Ekraf workbook. Penyuluh Hukum uses the December database workbook (`2026 Desember_Database_PH_947`).

## Context

`MasterJfImport` reads a heading row and maps these slugs: `nip`, `nama`, `golruang`, `jabatan`, `unit_kerja` (or `unit_kerjakanwil`), `instansi`, `pengangkatan`, `status`, `status_kepegawaian`, `provinsi`. It upserts by NIP. Kluster (`type`) comes from `ClientMatchingService::determineAgencyInfo()` on instansi and unit kerja, then from `MasterJfAgencyResolver` when those names match an agency.

The Kemen Ekraf sheet matches that mapping. Its first row includes `Nama`, `NIP`, `Gol/Ruang`, `Jabatan`, `Unit Kerja`, `Instansi`, `Pengangkatan`, and `Status` (Aktif).

The December workbook does not. Sheet `PH_947_Desember_2026` (947 data rows) uses `NAMA`, `NIP`, `JABATAN`, `PROVINSI`, `K/L/LPNK/PEMDA`, `PROVINSI UNIT UTAMA`, `UNIT UTAMA`, `JABATAN CPNS`, `Pangkat/Golongan Ruang`, and `STATUS` (`PNS`, `PPPK`, or `PPPk`). A second sheet is a summary pivot. The upload limit stays 5 MB. Both sample files are under that limit.

Jabatan access for admin users is `admin_accesses.c_role_id`. In this app, `1` is Analis Hukum and `2` is Penyuluh Hukum. Super admins are not limited to one jabatan.

## Decisions

| Topic | Choice |
| --- | --- |
| Who picks the template | The uploader's jabatan, not header auto-detect as the primary rule |
| Only Analis Hukum | Kemen Ekraf template, current mapping |
| Only Penyuluh Hukum | December database template |
| Both jabatan, or super admin | Required **Jabatan** select on the import form: Analis Hukum or Penyuluh Hukum |
| Other jabatan only | Hide **Import Data** |
| Wrong file for the chosen jabatan | Reject the file and import nothing |
| December Instansi | `K/L/LPNK/PEMDA` |
| December Unit Kerja | `UNIT UTAMA` only |
| December Status Kepegawaian | `STATUS`, uppercased (`PPPk` becomes `PPPK`) |
| December Status | Always **Aktif** |
| December Pengangkatan | Empty |
| `PROVINSI UNIT UTAMA` and `JABATAN CPNS` | Ignored for storage and for Kluster |
| Kluster | Existing rules on Instansi and Unit Kerja only |
| Sheets | First sheet only |
| Matching NIP | Update, including overwriting a field that the chosen template leaves empty |
| Unresolved pangkat | `reg_grade_id` stays null. No new grade aliases in this work |

## Approach

**Approach 1 (chosen):** Keep one import action. Resolve an expected template from the user, then accept the file only when the first sheet's headings match that template. Normalize the row into the keys `MasterJfImport` already stores.

Rejected:

- Header auto-detect as the only switch. The user chose jabatan as the switch.
- Two import buttons. Same job, extra menu surface.
- A template dropdown for every uploader. Users with one jabatan should not have to choose.

## Architecture

```text
Import Data action
        │
        ├── MasterJfImportTemplateResolver
        │     user admin accesses + optional form jabatan
        │     → AnalisHukum | PenyuluhHukum
        │
        ├── Heading check on sheet index 0
        │     must match the expected template
        │
        ├── Row normalizer
        │     template-specific columns → canonical keys
        │
        └── MasterJfImport (existing upsert, grade, kluster, agency)
```

No migration. No new `master_jf` columns.

## Template resolution

Consider only admin-access role ids `1` and `2`.

| User | Form | Expected template |
| --- | --- | --- |
| Not super admin, accesses include `1` and exclude `2` | No jabatan field | Analis Hukum / Kemen Ekraf |
| Not super admin, accesses include `2` and exclude `1` | No jabatan field | Penyuluh Hukum / December database |
| Not super admin, accesses include `1` and `2` | Required jabatan select | The selected jabatan |
| Super admin | Required jabatan select, even when they also have one access | The selected jabatan |
| Not super admin, accesses include neither `1` nor `2` | Action hidden | No import |

Helper text names the expected file: Kemen Ekraf for Analis Hukum, and the December database shape for Penyuluh Hukum.

## Heading signatures

Maatwebsite heading slugs, underscore separator. Compare the first row of sheet index 0 before any `master_jf` write.

| Template | Required slugs |
| --- | --- |
| Kemen Ekraf | `golruang`, `unit_kerja`, `instansi`, `pengangkatan` |
| December database | `pangkatgolongan_ruang`, `kllpnkpemda`, `unit_utama` |

`K/L/LPNK/PEMDA` slugs to `kllpnkpemda`. `Pangkat/Golongan Ruang` slugs to `pangkatgolongan_ruang`. `Gol/Ruang` slugs to `golruang`.

Extra columns are allowed. The check looks only for the required slugs of the expected template. If those slugs are missing, stop. Notification: the file does not match the template for that jabatan. Delete the uploaded file, as the action already does. Import zero rows.

## December row mapping

| Source slug | Canonical value |
| --- | --- |
| `nama` | `nama` |
| `nip` | `nip` |
| `jabatan` | `jabatan` |
| `pangkatgolongan_ruang` | `golruang` |
| `provinsi` | `provinsi` |
| `kllpnkpemda` | `instansi` |
| `unit_utama` | `unit_kerja` |
| `status` | `status_kepegawaian` after trim and `strtoupper` |
| — | `status` = `Aktif` |
| — | `pengangkatan` = null |

Do not read `provinsi_unit_utama` or `jabatan_cpns`.

Kemen Ekraf rows keep the current canonical mapping, including `unit_kerjakanwil` as a fallback for unit kerja.

## Persistence rules that stay

- Empty rows are skipped.
- A data row without NIP aborts the import with the current exception.
- Upsert key remains `nip`.
- `c_role_id` still comes from jabatan text: `Analis Hukum` → `1`, `Penyuluh Hukum` → `2`.
- Golongan uses `RegGradeResolver::resolveId()`. A value it cannot match, including PPPK pangkat `IX` and lookalike characters such as `l` in place of `I`, stores null.
- Kluster uses `determineAgencyInfo(instansi, unit_kerja)` and `MasterJfAgencyResolver`. For a December row those arguments are `K/L/LPNK/PEMDA` and `UNIT UTAMA`.
- When the resolver finds an agency, Kluster follows that agency. When it does not, the text rule result is stored and an existing agency link is left in place, as today.
- December `status` `Aktif` is stored as `ClientStatus::Active`.
- Unknown status kepegawaian after uppercasing is stored as null.

## UI

The import action stays on the Master Data JF list. File rules stay: `.xlsx` / `.xls`, private disk `imports/master-jf`, max 5 MB.

When the jabatan select is shown, it is required and offers only Analis Hukum and Penyuluh Hukum. The action reads that value before opening the workbook.

## Error handling

| Case | Result |
| --- | --- |
| Missing or invalid upload path | Existing failure notification, nothing imported |
| Headings do not match the expected template | Failure notification naming the expected template, nothing imported |
| Data row without NIP | Existing abort, message includes the name when present |
| Reader exception | Existing failure notification |

A heading mismatch must be detected before the first `updateOrCreate`.

## Testing

- Existing Kemen Ekraf import tests still pass for a canonical Ekraf row.
- A December row stores instansi from `K/L/LPNK/PEMDA`, unit kerja from `UNIT UTAMA`, provinsi, pangkat through the grade resolver, status `active`, and status kepegawaian `PNS` or `PPPK`.
- `PPPk` becomes `PPPK`.
- `provinsi_unit_utama` does not change instansi, unit kerja, or the arguments passed to Kluster resolution.
- Pengangkatan on an existing NIP becomes null when the December template is imported.
- The summary sheet is not imported. Only sheet index 0 is read.
- Resolver: single `1` → Analis Hukum with no form value; single `2` → Penyuluh Hukum; both → requires a choice; super admin → requires a choice; neither → no template.
- A December heading set is rejected for Analis Hukum, and an Ekraf heading set is rejected for Penyuluh Hukum, with no new `master_jf` row.

## Out of scope

- Changing Kluster keyword rules.
- Saving `PROVINSI UNIT UTAMA` or `JABATAN CPNS`.
- Adding grade aliases for `IX` or corrected `I`/`l` pangkat text.
- Raising the 5 MB limit.
- Changing who can open Master Data JF, beyond hiding import when the account has neither jabatan.
