<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * @var array<string, list<string>>
     */
    private array $grants = [
        'read whatsapp channels' => ['admin'],
        'whatsapp connect' => ['admin'],
        'whatsapp disconnect' => ['admin'],
        'manage whatsapp settings' => ['admin'],
        'manage whatsapp templates' => ['admin'],
        'send whatsapp broadcasts' => ['admin'],
        'read whatsapp usage' => ['admin'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->grants as $permissionName => $roles) {
            $permission = Permission::query()->firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);

            $roleIds = DB::table('roles')
                ->whereIn('name', [...$roles, 'platform-admin'])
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
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::query()->whereIn('name', array_keys($this->grants))->delete();
    }
};
