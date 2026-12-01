# Multiple Konversi SKP → AK rows

**Date:** 2026-12-01  
**Status:** Approved for implementation planning

## Goal

On **Konversi Kinerja (SKP) ke Angka Kredit**, let clients enter **multiple** nomor + nilai pairs via **Tambah Konversi AK**, instead of stuffing several nomor into one comma-separated field. Keep a **single** combined PDF upload.

## Decisions

| Topic | Decision |
|---|---|
| First nomor + nilai | Required when submission is StartFrom2023 |
| Extra rows | Optional; no hard max |
| Partial extra row | If either field filled, both required; empty rows stripped on save |
| File upload | One PDF (`x_skp2ak_file`), unchanged |
| Stored total of nilai | No — pairs only (Approach A) |
| Storage | JSON column + Filament Repeater (Approach 1) |
| Akumulasi SKP / PAK | Out of scope |

## Data model

- Add nullable JSON column `x_skp2ak_conversions` on `client_point_submissions`.
- Shape: `[{"number": "...", "point": 12.5}, ...]` (array order = UI order).
- Keep `x_skp2ak_file` as today.
- One-time data migration / backfill:
  - Build JSON from existing `x_skp2ak_number` / `x_skp2ak_point`.
  - Split comma-separated numbers into separate rows.
  - Attach the single historical `point` to the **first** row only; leave point null/absent on further rows from the split when only one point existed.
  - Leave JSON null/empty when both legacy fields were empty.
- After migrate: form stops writing `x_skp2ak_number` / `x_skp2ak_point`. **Do not drop** those columns in this change (rollback / inspection).
- Model: cast `x_skp2ak_conversions` to `array`.

## Form UI (Create + Edit)

Shared via `ClientPointCreate::getSKP2AKConversionForm()` (Edit already reuses it).

- Replace the two text inputs and the “pisahkan dengan koma” disclaimer with a **Repeater** on `x_skp2ak_conversions`.
- Each item: **Nomor Konversi Predikat Kinerja** + **Nilai Angka Kredit Hasil Konversi** (numeric).
- Add-action label: **Tambah Konversi AK**; items removable; no max.
- Default: one empty row when the fieldset is shown (StartFrom2023).
- Validation when StartFrom2023:
  - At least one complete pair (nomor + nilai).
  - Extra rows: both fields required if either is filled; fully empty rows removed before persist.
- Before-2023: fieldset remains hidden; conversions not required.
- `getSKP2AkFileUploadField()`: unchanged (one PDF; existing gabungan-PDF helper text still applies).

## Scope

**In scope**

- Create + Edit repeater UI, JSON column, cast, backfill migration, validation as above.
- StartFrom2023 visibility rules unchanged in spirit.

**Out of scope**

- Akumulasi SKP, PAK fields.
- File-per-row uploads.
- Stored sum of nilai.
- Child table.
- Dropping `x_skp2ak_number` / `x_skp2ak_point`.
- Admin list/column changes (nothing else currently displays those scalars).

## Testing

- Create StartFrom2023 with one pair → JSON saved correctly.
- Create with first pair + one extra pair → both saved; empty trailing row not stored.
- Create missing first pair → validation fails.
- Extra row with only nomor (or only nilai) → validation fails.
- Before-2023 → conversions not required.
- Migration backfill: single legacy pair; comma-separated numbers with one historical point on first row.
