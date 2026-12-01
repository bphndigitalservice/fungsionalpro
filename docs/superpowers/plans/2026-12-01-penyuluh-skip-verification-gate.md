# Penyuluh Hukum Skip Verification Gate Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let unverified Penyuluh Hukum clients open verification-gated client menus (still requiring photo); Analis Hukum keep the verification requirement; UKOM and Dashboard notice unchanged; revert later by emptying a config list.

**Architecture:** Add `client_menu.skip_verification_c_role_ids` to `config/fungsional-pro.php` (default `[2]`). Teach `ClientMenuAccess::clientMayAccessVerifiedClientMenuItem()` to return true for client-without-SuperAdmin users whose `c_role_id` is in that list. Filament resources already call this helper, so no resource edits. UKOM keeps `UkomApplication::clientMaySubmit()` as-is.

**Tech Stack:** Laravel 12, Filament v3, PHPUnit 11, RefreshDatabase, SQLite in-memory

## Global Constraints

- Spec: `docs/superpowers/specs/2026-12-01-penyuluh-skip-verification-gate-design.md`
- Default skip list: `c_role_id` `2` (Penyuluh Hukum), matching Register’s `1` = AH / `2` = PH convention
- Photo gate stays AND’d via existing `ChecksPhotoUpload` / `GatesAngkaKreditAccess`
- Do not change `UkomApplication::clientMaySubmit()`, `Dashboard::mount()` notice, or Filament resources
- `is_verified` is `$guarded` on `Client` — use `forceFill` in tests
- In tests, do not assume auto-increment `id === 2` unless you created the row that way; set config to the PH role’s actual id, or create AH then PH so PH lands on `2`
- Conventional commits; PHPUnit (not Pest); commit after each task

---

## File structure

| File | Responsibility |
| --- | --- |
| `config/fungsional-pro.php` | `client_menu.skip_verification_c_role_ids` default `[2]` |
| `app/Concerns/Filament/ClientMenuAccess.php` | Skip verification when client `c_role_id` is in that list |
| `tests/Feature/Filament/ClientMenuAccessHelpersTest.php` | Helper: PH skip, AH still locked, empty config reverts |
| `tests/Feature/Filament/ClientMenuVerificationGateTest.php` | Nav/photo: unverified PH + photo allowed; without photo blocked |
| `tests/Feature/Ukom/PengajuanUkomFlowTest.php` | Unverified PH still cannot submit UKOM |

**Do not modify:** Filament resources/pages that already use `ClientMenuAccess`, `ChecksPhotoUpload`, `GatesAngkaKreditAccess`, Dashboard copy, UKOM submit rules.

---

### Task 1: Helper tests + config + ClientMenuAccess skip

**Files:**
- Modify: `config/fungsional-pro.php`
- Modify: `app/Concerns/Filament/ClientMenuAccess.php`
- Modify: `tests/Feature/Filament/ClientMenuAccessHelpersTest.php`

**Interfaces:**
- Consumes: `config('fungsional-pro.client_menu.skip_verification_c_role_ids')` as `array<int>`
- Produces: `ClientMenuAccess::clientMayAccessVerifiedClientMenuItem(?User $user = null, ?Client $client = null): bool` returns `true` for skip-listed unverified clients; otherwise unchanged
- Produces (optional helper for clarity, allowed): `ClientMenuAccess::clientRoleSkipsVerification(?Client $client = null): bool`

- [ ] **Step 1: Extend helper tests (failing)**

In `tests/Feature/Filament/ClientMenuAccessHelpersTest.php`, update `makeClientUser` to accept an optional role name (default Analis Hukum), and add these tests:

```php
protected function makeClientUser(
    Verified $verified = Verified::Unverified,
    string $roleName = 'Analis Hukum',
): array {
    $user = User::factory()->create();
    $user->assignRole(SystemRole::Client->value);

    $role = CRole::create(['role_name' => $roleName, 'active' => true]);

    $client = Client::create([
        'user_id' => $user->id,
        'c_role_id' => $role->id,
        'nip' => '19900101202012'.str_pad((string) ++self::$nipSequence, 4, '0', STR_PAD_LEFT),
        'type' => ClientCluster::Central,
        'agency_type' => 'department',
        'agency_id' => 1,
    ]);

    $client->forceFill([
        'is_verified' => $verified,
        'verified_at' => $verified === Verified::Verified ? now() : null,
    ])->save();

    return [$user->fresh(), $client->fresh()];
}

public function test_unverified_penyuluh_hukum_may_access_verified_menu_items(): void
{
    [$user, $client] = $this->makeClientUser(Verified::Unverified, 'Penyuluh Hukum');

    config(['fungsional-pro.client_menu.skip_verification_c_role_ids' => [(int) $client->c_role_id]]);

    $this->assertTrue(ClientMenuAccess::clientMayAccessVerifiedClientMenuItem($user, $client));
}

public function test_unverified_analis_hukum_still_may_not_access_verified_menu_items(): void
{
    [$user, $client] = $this->makeClientUser(Verified::Unverified, 'Analis Hukum');

    config(['fungsional-pro.client_menu.skip_verification_c_role_ids' => [2]]);

    $this->assertFalse(ClientMenuAccess::clientMayAccessVerifiedClientMenuItem($user, $client));
}

public function test_empty_skip_list_restores_verification_requirement_for_penyuluh(): void
{
    [$user, $client] = $this->makeClientUser(Verified::Unverified, 'Penyuluh Hukum');

    config(['fungsional-pro.client_menu.skip_verification_c_role_ids' => []]);

    $this->assertFalse(ClientMenuAccess::clientMayAccessVerifiedClientMenuItem($user, $client));
}
```

Keep existing `test_unverified_client_may_not_access_verified_menu_items` (defaults to Analis Hukum).

- [ ] **Step 2: Run helper tests — expect fail**

Run:

```bash
php artisan test --filter=ClientMenuAccessHelpersTest
```

Expected: FAIL on `test_unverified_penyuluh_hukum_may_access_verified_menu_items` (returns `false` because skip not implemented / config missing).

- [ ] **Step 3: Add config**

In `config/fungsional-pro.php`, append:

```php
    // Client menu verification gate: c_role_id values that may open
    // verified-only menus without clients.is_verified. Empty = all roles need verify.
    'client_menu' => [
        'skip_verification_c_role_ids' => [2],
    ],
```

- [ ] **Step 4: Implement skip in ClientMenuAccess**

Replace `clientMayAccessVerifiedClientMenuItem` in `app/Concerns/Filament/ClientMenuAccess.php` with:

```php
public static function clientMayAccessVerifiedClientMenuItem(?User $user = null, ?Client $client = null): bool
{
    $user ??= auth()->user();

    if ($user === null) {
        return false;
    }

    if (! static::isClientWithoutSuperAdmin($user)) {
        return true;
    }

    $client ??= $user->client;

    if (static::clientRoleSkipsVerification($client)) {
        return true;
    }

    return static::clientProfileIsVerified($client);
}

public static function clientRoleSkipsVerification(?Client $client = null): bool
{
    $client ??= Client::current();

    if ($client === null || $client->c_role_id === null) {
        return false;
    }

    $skipIds = array_map('intval', config('fungsional-pro.client_menu.skip_verification_c_role_ids', []));

    return in_array((int) $client->c_role_id, $skipIds, true);
}
```

- [ ] **Step 5: Run helper tests — expect pass**

Run:

```bash
php artisan test --filter=ClientMenuAccessHelpersTest
```

Expected: PASS (all methods in that class).

- [ ] **Step 6: Commit**

```bash
git add config/fungsional-pro.php app/Concerns/Filament/ClientMenuAccess.php tests/Feature/Filament/ClientMenuAccessHelpersTest.php
git commit -m "feat(filament): allow configured c_roles to skip client verification gate"
```

---

### Task 2: Filament nav + photo gate coverage for PH

**Files:**
- Modify: `tests/Feature/Filament/ClientMenuVerificationGateTest.php`

**Interfaces:**
- Consumes: `ClientMenuAccess` behavior from Task 1; `ClientActivityResource::shouldRegisterNavigation()` (photo AND verification helper)
- Produces: proof unverified PH + photo can register allowlist nav; unverified PH without photo cannot

- [ ] **Step 1: Extend actingAsClient + add PH tests**

In `tests/Feature/Filament/ClientMenuVerificationGateTest.php`, change `actingAsClient` to accept a role name and configure the skip list when creating Penyuluh Hukum:

```php
protected function actingAsClient(
    Verified $verified,
    bool $withPhoto = true,
    string $roleName = 'Analis Hukum',
): User {
    $user = User::factory()->create();
    $user->assignRole(SystemRole::Client->value);

    $role = CRole::create(['role_name' => $roleName, 'active' => true]);

    $client = Client::create([
        'user_id' => $user->id,
        'c_role_id' => $role->id,
        'nip' => fake()->unique()->numerify('##################'),
        'type' => ClientCluster::Central,
        'agency_type' => 'department',
        'agency_id' => 1,
    ]);

    $client->forceFill([
        'is_verified' => $verified,
        'verified_at' => $verified === Verified::Verified ? now() : null,
    ])->save();

    if ($roleName === 'Penyuluh Hukum') {
        config(['fungsional-pro.client_menu.skip_verification_c_role_ids' => [(int) $role->id]]);
    }

    if ($withPhoto) {
        $client->identity()->update([
            'photo' => 'clients/photo.jpg',
        ]);
    }

    $this->actingAs($user->fresh());

    return $user->fresh();
}

public function test_unverified_penyuluh_with_photo_can_register_allowlist_nav(): void
{
    $this->actingAsClient(Verified::Unverified, withPhoto: true, roleName: 'Penyuluh Hukum');

    $this->assertTrue(ClientActivityResource::shouldRegisterNavigation());
    $this->assertTrue(ClientCompetenceResource::shouldRegisterNavigation());
    $this->assertTrue(ClientEducationResource::shouldRegisterNavigation());
}

public function test_unverified_penyuluh_without_photo_still_blocked_by_photo_gate(): void
{
    $this->actingAsClient(Verified::Unverified, withPhoto: false, roleName: 'Penyuluh Hukum');

    $this->assertFalse(ClientActivityResource::shouldRegisterNavigation());
    $this->assertFalse(ClientActivityResource::canAccess());
}
```

Existing AH unverified tests stay as-is (still expect blocked).

- [ ] **Step 2: Run gate tests**

Run:

```bash
php artisan test --filter=ClientMenuVerificationGateTest
```

Expected: PASS (including new PH cases; AH unverified still fail nav).

- [ ] **Step 3: Commit**

```bash
git add tests/Feature/Filament/ClientMenuVerificationGateTest.php
git commit -m "test(filament): cover Penyuluh Hukum skip of verification gate with photo still required"
```

---

### Task 3: UKOM still requires verification for PH + Angka Kredit smoke

**Files:**
- Modify: `tests/Feature/Ukom/PengajuanUkomFlowTest.php`
- Modify: `tests/Feature/Filament/AngkaKreditVerificationGateTest.php` (optional small assert; preferred for AK coverage)

**Interfaces:**
- Consumes: unchanged `UkomApplication::clientMaySubmit()`; `GatesAngkaKreditAccess` which uses `ClientMenuAccess`
- Produces: unverified PH cannot submit UKOM; unverified PH + photo can access Angka Kredit list nav

- [ ] **Step 1: Add UKOM PH regression test**

In `PengajuanUkomFlowTest`, find `actingAsClient` (or add a PH variant). Add:

```php
public function test_unverified_penyuluh_client_still_cannot_submit_ukom(): void
{
    $user = User::factory()->create();
    $user->assignRole(SystemRole::Client->value);

    $client = Client::create([
        'user_id' => $user->id,
        'c_role_id' => $this->ph->id,
        'nip' => fake()->unique()->numerify('##################'),
        'type' => ClientCluster::Central,
        'agency_type' => RegDepartment::class,
        'agency_id' => $this->department->id,
    ]);

    $client->forceFill([
        'is_verified' => Verified::Unverified,
        'verified_at' => null,
    ])->save();

    $client->identity()->update(['photo' => 'clients/photo.jpg']);

    config(['fungsional-pro.client_menu.skip_verification_c_role_ids' => [(int) $this->ph->id]]);

    $this->actingAs($user->fresh());

    $this->assertTrue(PengajuanUkomPage::shouldRegisterNavigation());
    $this->assertFalse(UkomApplication::clientMaySubmit());

    Livewire::test(PengajuanUkomPage::class)
        ->assertSuccessful()
        ->call('submit')
        ->assertHasErrors();
}
```

Match `agency_type` / fields to the existing `actingAsClient` helper in this file if it differs — copy that helper’s Client::create shape exactly and only change `c_role_id` to `$this->ph->id`.

- [ ] **Step 2: Add Angka Kredit PH nav test**

In `AngkaKreditVerificationGateTest.php`, extend `actingAsClient` the same way as Task 2 (role name + config for PH), then add:

```php
public function test_unverified_penyuluh_with_photo_can_access_angka_kredit_nav(): void
{
    $user = $this->actingAsClient(Verified::Unverified, withPhoto: true, roleName: 'Penyuluh Hukum');

    foreach (['page_ClientPointList', 'page_ClientPointCreate'] as $permission) {
        Permission::findOrCreate($permission, 'web');
        $user->givePermissionTo($permission);
    }

    $this->assertTrue(ClientPointList::shouldRegisterNavigation());
    $this->assertTrue(ClientPointCreate::shouldRegisterNavigation());
}
```

Mirror how existing tests in this file grant page permissions (read the rest of the file and match that pattern if different).

- [ ] **Step 3: Run UKOM + AK + helper suite**

Run:

```bash
php artisan test --filter="ClientMenuAccessHelpersTest|ClientMenuVerificationGateTest|AngkaKreditVerificationGateTest|test_unverified_penyuluh_client_still_cannot_submit_ukom|test_unverified_client_sees_nav_but_cannot_submit"
```

Expected: PASS.

- [ ] **Step 4: Commit**

```bash
git add tests/Feature/Ukom/PengajuanUkomFlowTest.php tests/Feature/Filament/AngkaKreditVerificationGateTest.php
git commit -m "test: keep UKOM verification for PH; allow Angka Kredit when PH skips gate"
```

---

## Spec coverage self-check

| Spec requirement | Task |
| --- | --- |
| PH skip verification for gated menus | Task 1 + 2 |
| AH still requires verification | Task 1 (existing + new AH assert) |
| Photo still required | Task 2 |
| UKOM still requires verification | Task 3 |
| Dashboard notice unchanged | No code change (explicit non-goal) |
| Config list empty reverts | Task 1 |
| Default skip id `2` in config | Task 1 Step 3 |
| No Filament resource edits | Honored |

## Placeholder / consistency self-check

- No TBD steps; full test and implementation snippets included
- Helper method name `clientRoleSkipsVerification` used consistently
- Config key `fungsional-pro.client_menu.skip_verification_c_role_ids` used consistently
