<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::firstOrCreate(['name' => 'secretary', 'guard_name' => 'web']);
        $permissions = Permission::whereIn('name', [
            'view appointments',
            'create appointments',
            'edit appointments',
            'mark complete appointments',
            'mark no-show appointments',
        ])->get();

        $role->syncPermissions($permissions);
    }

    public function down(): void
    {
        // Keep the role on rollback so existing employee access records are not destroyed.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
