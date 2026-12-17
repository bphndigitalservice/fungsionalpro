<?php

use App\Enums\SystemRole;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $clientWidget = Permission::findOrCreate('widget_ClientNextStepsWidget', 'web');
        $staffWidget = Permission::findOrCreate('widget_StaffQueueOverviewWidget', 'web');

        foreach ([SystemRole::Client, SystemRole::CalonJf] as $role) {
            Role::findOrCreate($role->value, 'web')->givePermissionTo($clientWidget);
        }

        foreach ([
            SystemRole::Verifier,
            SystemRole::Admin,
            SystemRole::AdminInstansi,
            SystemRole::SuperAdmin,
        ] as $role) {
            Role::findOrCreate($role->value, 'web')->givePermissionTo($staffWidget);
        }
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', [
                'widget_ClientNextStepsWidget',
                'widget_StaffQueueOverviewWidget',
            ])
            ->delete();
    }
};
