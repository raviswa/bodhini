<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/**
 * Give existing installs the ID card permissions.
 */
return new class extends Migration
{
    /**
     * @var array<string, list<string>>
     */
    private array $grants = [
        'issue id cards' => ['admin'],
        'print id cards' => ['admin'],
        'scan attendance' => ['admin', 'teacher'],
        'manage attendance settings' => ['admin'],
        'view attendance reports' => ['admin', 'teacher'],
    ];

    public function up(): void
    {
        foreach ($this->grants as $name => $roleNames) {
            if (Permission::query()->where('name', $name)->where('guard_name', 'web')->exists()) {
                continue;
            }

            $permission = Permission::findOrCreate($name, 'web');

            $roleIds = DB::table('roles')
                ->whereIn('name', [...$roleNames, 'platform-admin'])
                ->pluck('id');

            foreach ($roleIds as $roleId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permission->id,
                    'role_id' => $roleId,
                ]);
            }
        }
    }

    public function down(): void
    {
        $names = array_keys($this->grants);
        $permissionIds = Permission::query()->whereIn('name', $names)->pluck('id');

        DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
        Permission::query()->whereIn('name', $names)->delete();
    }
};
