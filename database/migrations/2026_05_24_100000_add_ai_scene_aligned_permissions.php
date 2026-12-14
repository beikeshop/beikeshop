<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Scene-aligned agent permissions (underscore naming).
     *
     * @var array<int, string>
     */
    private array $permissions = [
        'ai_agent_supervisor',
        'ai_agent_order_analysis',
        'ai_agent_product_catalog',
        'ai_agent_customer_insight',
    ];

    public function up(): void
    {
        $guard = 'web_admin';

        foreach ($this->permissions as $permission) {
            Permission::findOrCreate($permission, $guard);
        }

        try {
            $adminRole = Role::findByName('admin', $guard);
            $adminRole->givePermissionTo($this->permissions);
        } catch (\Throwable) {
        }
    }

    public function down(): void
    {
        $guard = 'web_admin';

        foreach ($this->permissions as $permission) {
            $model = Permission::where('name', $permission)
                ->where('guard_name', $guard)
                ->first();

            if ($model) {
                $model->delete();
            }
        }
    }
};
