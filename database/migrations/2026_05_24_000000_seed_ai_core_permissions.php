<?php

use Beike\Ai\Support\AiPermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $guard = 'web_admin';

        foreach (AiPermissionCatalog::routeCodes() as $permission) {
            Permission::findOrCreate($permission, $guard);
        }

        try {
            $adminRole = Role::findByName('admin', $guard);
            $adminRole->givePermissionTo(AiPermissionCatalog::routeCodes());
        } catch (\Throwable) {
        }
    }

    public function down(): void
    {
        $guard = 'web_admin';

        foreach (AiPermissionCatalog::routeCodes() as $permission) {
            $model = Permission::where('name', $permission)
                ->where('guard_name', $guard)
                ->first();

            if ($model) {
                $model->delete();
            }
        }
    }
};
