<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Let the administrators of an existing install keep and apply signatures and seals.
     */
    public function up(): void
    {
        $name = 'manage document signatures';

        if (Permission::query()->where('name', $name)->where('guard_name', 'web')->exists()) {
            return;
        }

        $permission = Permission::findOrCreate($name, 'web');

        $roleIds = DB::table('roles')
            ->whereNull('school_id')
            ->whereIn('name', ['admin', 'platform-admin'])
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            DB::table('role_has_permissions')->insertOrIgnore([
                'permission_id' => $permission->id,
                'role_id' => $roleId,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'manage document signatures')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
