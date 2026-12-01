# Penyuluh Hukum skip client verification gate

**Date:** 2026-12-01  
**Status:** Approved for implementation planning

## Goal

Let **Penyuluh Hukum** clients use verification-gated client features without waiting for identitas verification. **Analis Hukum** keep the current rule: must be verified first.

## Decisions

| Topic | Decision |
|---|---|
| Penyuluh Hukum (`c_role_id = 2`) | Skip identitas verification for gated menus |
| Analis Hukum (`c_role_id = 1`) | Still require `is_verified === Verified` |
| Photo gate | Still required for both roles |
| Pengajuan UKOM | Still require verification for all clients (including PH) |
| Dashboard verify notice | Still show for unverified PH |
| Approach | Extend `ClientMenuAccess` only (Approach 1) |
| Revert later | Empty config list `client_menu.skip_verification_c_role_ids` |

## Behavior matrix

| Client | Unverified + has photo | Unverified + no photo | UKOM submit | Dashboard verify notice |
|---|---|---|---|---|
| Penyuluh Hukum | Features open | Blocked by photo | Blocked (must be verified) | Shown |
| Analis Hukum | Features blocked | Blocked | Blocked | Shown |

“Features” means the menus already gated by `ClientMenuAccess::clientMayAccessVerifiedClientMenuItem()` (and traits that call it), including Kegiatan, Diklat/Kompetensi, Pendidikan, and Angka Kredit (Angka Kredit also keeps its photo check).

## Architecture

1. Add config under existing `config/fungsional-pro.php`:

```php
'client_menu' => [
    // c_role_id values that may open verified-only client menus without is_verified.
    // Empty array restores previous behavior for all roles (e.g. require PH again).
    'skip_verification_c_role_ids' => [2],
],
```

2. Update `App\Concerns\Filament\ClientMenuAccess::clientMayAccessVerifiedClientMenuItem()`:

- Non–client-without-SuperAdmin users: unchanged (`true`).
- Client without SuperAdmin whose `c_role_id` is in `config('fungsional-pro.client_menu.skip_verification_c_role_ids')`: return `true` (skip verification check).
- Otherwise: require `clientProfileIsVerified()` as today.

3. Do **not** change:

- `UkomApplication::clientMaySubmit()`
- `ChecksPhotoUpload` / photo requirements
- `Dashboard::mount()` verify notice
- Individual Filament resources (they already call the shared helper)

## Revert path

Set `client_menu.skip_verification_c_role_ids` to `[]`, deploy / clear config cache. No code search across resources.

## Testing

Extend existing Filament access tests:

- Unverified PH + photo → `clientMayAccessVerifiedClientMenuItem` / allowlisted nav → allowed
- Unverified AH + photo → still blocked
- Unverified PH + no photo → still blocked by photo gate on resources that use it
- Config list empty → unverified PH blocked again
- UKOM: client (including PH) still cannot submit while unverified

## Out of scope

- DB flag / admin UI on `c_roles`
- Changing UKOM or Dashboard copy
- Removing the photo gate for PH
- New roles beyond id `2` unless added to the config list later
