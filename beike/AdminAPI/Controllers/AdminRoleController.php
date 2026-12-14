<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Requests\AdminRoleRequest;
use Beike\Admin\Repositories\AdminRoleRepo;
use Beike\Admin\Repositories\PermissionRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;

class AdminRoleController
{
    public function index()
    {
        return hook_filter('admin_api.admin_role.index.data', [
            'roles' => Role::query()->get(),
        ]);
    }

    public function show(int $roleId)
    {
        Cache::forget('spatie.permission.cache');

        $role           = Role::query()->findOrFail($roleId);
        $permissionRepo = (new PermissionRepo)->setRole($role);

        return hook_filter('admin_api.admin_role.show.data', [
            'role'               => $role,
            'core_permissions'   => $permissionRepo->getRoleCorePermissions(),
            'plugin_permissions' => $permissionRepo->getRolePluginPermissions(),
        ]);
    }

    public function store(AdminRoleRequest $request): JsonResponse
    {
        try {
            $role = AdminRoleRepo::createAdminRole($request->toArray());

            return json_success(trans('common.created_success'), $role);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function update(AdminRoleRequest $request, int $roleId): JsonResponse
    {
        try {
            $requestData       = $request->toArray();
            $requestData['id'] = $roleId;
            $role              = AdminRoleRepo::updateAdminRole($requestData);

            return json_success(trans('common.updated_success'), $role);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(int $roleId): JsonResponse
    {
        try {
            AdminRoleRepo::deleteAdminRole($roleId);

            return json_success(trans('common.deleted_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }
}
