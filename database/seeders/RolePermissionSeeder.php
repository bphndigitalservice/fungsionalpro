<?php

namespace Database\Seeders;

use App\Enums\SystemRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Permission::findOrCreate('widget_ClientNextStepsWidget', 'web');
        Permission::findOrCreate('widget_StaffQueueOverviewWidget', 'web');

        $superAdmin = Role::findByName(SystemRole::SuperAdmin->value);

        foreach ($superAdmin->permissions() as $permission) {
            $superAdmin->revokePermissionTo($permission);
        }

        $superAdmin->givePermissionTo($this->superAdminPermissions());

        Role::findByName(SystemRole::Client->value)
            ->givePermissionTo($this->clientPermissions());
        Role::findOrCreate(SystemRole::CalonJf->value, 'web')
            ->givePermissionTo(['page_PengajuanUkomPage', 'widget_ClientNextStepsWidget']);
        Role::findOrCreate(SystemRole::AdminInstansi->value, 'web')
            ->givePermissionTo(['widget_StaffQueueOverviewWidget']);
        Role::findByName(SystemRole::Verifier->value)
            ->givePermissionTo($this->verifierPermissions());
        Role::findByName(SystemRole::Admin->value)
            ->givePermissionTo($this->adminPermissions());
    }

    public function verifierPermissions(): array
    {
        return [
            'page_PointSubmissionVerificationWorkspace',
            'page_ClientIdentityVerificationWorkspace',
            'widget_StaffQueueOverviewWidget',
        ];
    }

    public function clientPermissions(): array
    {
        return [
            'page_ClientProfilePage',
            'page_PengajuanUkomPage',
            'page_ClientPointCreate',
            'page_ClientPointList',
            'create_client',
            'update_client',
            'widget_PointOverview',
            'widget_ClientNextStepsWidget',
        ];
    }

    public function adminPermissions(): array
    {
        return [
            'widget_StaffQueueOverviewWidget',
            'view_client',
            'view_any_client',
            // 'create_client',
            'update_client',
            // 'restore_client',
            // 'restore_any_client',
            // 'replicate_client',
            // 'reorder_client',
            // 'delete_client',
            // 'delete_any_client',
            // 'force_delete_client',
            // 'force_delete_any_client',
            'view_client::point::submission::bag',
            'view_any_client::point::submission::bag',
            'create_client::point::submission::bag',
            'update_client::point::submission::bag',
            // 'restore_client::point::submission::bag',
            // 'restore_any_client::point::submission::bag',
            // 'replicate_client::point::submission::bag',
            // 'reorder_client::point::submission::bag',
            // 'delete_client::point::submission::bag',
            // 'delete_any_client::point::submission::bag',
            // 'force_delete_client::point::submission::bag',
            // 'force_delete_any_client::point::submission::bag',
            'view_reg::department',
            'view_any_reg::department',
            'create_reg::department',
            'update_reg::department',
            // 'restore_reg::department',
            // 'restore_any_reg::department',
            // 'replicate_reg::department',
            'reorder_reg::department',
            // 'delete_reg::department',
            // 'delete_any_reg::department',
            // 'force_delete_reg::department',
            // 'force_delete_any_reg::department',
            'view_reg::grade',
            'view_any_reg::grade',
            'create_reg::grade',
            'update_reg::grade',
            // 'restore_reg::grade',
            // 'restore_any_reg::grade',
            // 'replicate_reg::grade',
            // 'reorder_reg::grade',
            // 'delete_reg::grade',
            // 'delete_any_reg::grade',
            // 'force_delete_reg::grade',
            // 'force_delete_any_reg::grade',
            'view_reg::province',
            'view_any_reg::province',
            'create_reg::province',
            'update_reg::province',
            // 'restore_reg::province',
            // 'restore_any_reg::province',
            // 'replicate_reg::province',
            'reorder_reg::province',
            // 'delete_reg::province',
            // 'delete_any_reg::province',
            // 'force_delete_reg::province',
            // 'force_delete_any_reg::province',
            'view_reg::regency',
            'view_any_reg::regency',
            'create_reg::regency',
            'update_reg::regency',
            // 'restore_reg::regency',
            // 'restore_any_reg::regency',
            // 'replicate_reg::regency',
            // 'reorder_reg::regency',
            // 'delete_reg::regency',
            // 'delete_any_reg::regency',
            // 'force_delete_reg::regency',
            // 'force_delete_any_reg::regency',
        ];
    }

    public function referenceAdminPermissions(): array
    {
        return [
            'view_reg::department',
            'view_any_reg::department',
            'create_reg::department',
            'update_reg::department',
            'restore_reg::department',
            'restore_any_reg::department',
            'replicate_reg::department',
            'reorder_reg::department',
            'delete_reg::department',
            'delete_any_reg::department',
            'force_delete_reg::department',
            'force_delete_any_reg::department',
            'view_reg::grade',
            'view_any_reg::grade',
            'create_reg::grade',
            'update_reg::grade',
            'restore_reg::grade',
            'restore_any_reg::grade',
            'replicate_reg::grade',
            'reorder_reg::grade',
            'delete_reg::grade',
            'delete_any_reg::grade',
            'force_delete_reg::grade',
            'force_delete_any_reg::grade',
            'view_reg::province',
            'view_any_reg::province',
            'create_reg::province',
            'update_reg::province',
            'restore_reg::province',
            'restore_any_reg::province',
            'replicate_reg::province',
            'reorder_reg::province',
            'delete_reg::province',
            'delete_any_reg::province',
            'force_delete_reg::province',
            'force_delete_any_reg::province',
            'view_reg::regency',
            'view_any_reg::regency',
            'create_reg::regency',
            'update_reg::regency',
            'restore_reg::regency',
            'restore_any_reg::regency',
            'replicate_reg::regency',
            'reorder_reg::regency',
            'delete_reg::regency',
            'delete_any_reg::regency',
            'force_delete_reg::regency',
            'force_delete_any_reg::regency',
        ];
    }

    public function superAdminPermissions(): array
    {
        return [
            'view_c::role',
            'view_any_c::role',
            'create_c::role',
            'update_c::role',
            'restore_c::role',
            'restore_any_c::role',
            'replicate_c::role',
            'reorder_c::role',
            'delete_c::role',
            'delete_any_c::role',
            'force_delete_c::role',
            'force_delete_any_c::role',
            'view_client',
            'view_client',
            'view_any_client',
            'create_client',
            'update_client',
            'restore_client',
            'restore_any_client',
            'replicate_client',
            'reorder_client',
            'delete_client',
            'delete_any_client',
            'force_delete_client',
            'force_delete_any_client',
            'view_client::point::submission::bag',
            'view_any_client::point::submission::bag',
            'create_client::point::submission::bag',
            'update_client::point::submission::bag',
            'restore_client::point::submission::bag',
            'restore_any_client::point::submission::bag',
            'replicate_client::point::submission::bag',
            'reorder_client::point::submission::bag',
            'delete_client::point::submission::bag',
            'delete_any_client::point::submission::bag',
            'force_delete_client::point::submission::bag',
            'force_delete_any_client::point::submission::bag',
            'view_reg::department',
            'view_any_reg::department',
            'create_reg::department',
            'update_reg::department',
            'restore_reg::department',
            'restore_any_reg::department',
            'replicate_reg::department',
            'reorder_reg::department',
            'delete_reg::department',
            'delete_any_reg::department',
            'force_delete_reg::department',
            'force_delete_any_reg::department',
            'view_reg::grade',
            'view_any_reg::grade',
            'create_reg::grade',
            'update_reg::grade',
            'restore_reg::grade',
            'restore_any_reg::grade',
            'replicate_reg::grade',
            'reorder_reg::grade',
            'delete_reg::grade',
            'delete_any_reg::grade',
            'force_delete_reg::grade',
            'force_delete_any_reg::grade',
            'view_reg::province',
            'view_any_reg::province',
            'create_reg::province',
            'update_reg::province',
            'restore_reg::province',
            'restore_any_reg::province',
            'replicate_reg::province',
            'reorder_reg::province',
            'delete_reg::province',
            'delete_any_reg::province',
            'force_delete_reg::province',
            'force_delete_any_reg::province',
            'view_reg::regency',
            'view_any_reg::regency',
            'create_reg::regency',
            'update_reg::regency',
            'restore_reg::regency',
            'restore_any_reg::regency',
            'replicate_reg::regency',
            'reorder_reg::regency',
            'delete_reg::regency',
            'delete_any_reg::regency',
            'force_delete_reg::regency',
            'force_delete_any_reg::regency',
            'view_role',
            'view_any_role',
            'create_role',
            'update_role',
            'delete_role',
            'delete_any_role',
            'view_user',
            'view_any_user',
            'create_user',
            'update_user',
            'restore_user',
            'restore_any_user',
            'replicate_user',
            'reorder_user',
            'delete_user',
            'delete_any_user',
            'force_delete_user',
            'force_delete_any_user',
            'view_verifier::access',
            'view_any_verifier::access',
            'create_verifier::access',
            'update_verifier::access',
            'restore_verifier::access',
            'restore_any_verifier::access',
            'replicate_verifier::access',
            'reorder_verifier::access',
            'delete_verifier::access',
            'delete_any_verifier::access',
            'force_delete_verifier::access',
            'force_delete_any_verifier::access',
            'page_ClientProfilePage',
            'page_ClientPointCreate',
            'page_ClientPointList',
            // 'page_VerificationWorkspace',
            'page_Reference',
            'widget_PointOverview',
            'widget_StaffQueueOverviewWidget',
            'page_PointSubmissionVerificationWorkspace',
            'page_ClientIdentityVerificationWorkspace',
        ];
    }
}
