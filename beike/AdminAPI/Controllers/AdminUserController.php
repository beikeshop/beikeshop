<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Requests\AdminUserRequest;
use Beike\Admin\Repositories\AdminUserRepo;
use Beike\Admin\Http\Resources\AdminUserDetail;
use Beike\Models\AdminUser;
use Beike\Repositories\LanguageRepo;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class AdminUserController
{
    public function index()
    {
        $adminUsers = AdminUser::query()->with(['roles'])->get();

        return hook_filter('admin_api.admin_user.index.data', [
            'admin_users' => AdminUserDetail::collection($adminUsers),
            'admin_roles' => Role::query()->get(),
            'languages'   => LanguageRepo::all(),
        ]);
    }

    public function show(AdminUser $adminUser)
    {
        $adminUser->load('roles');

        return hook_filter('admin_api.admin_user.show.data', new AdminUserDetail($adminUser));
    }

    public function store(AdminUserRequest $request)
    {
        $adminUser = AdminUserRepo::createAdminUser($request->toArray());
        $adminUser->load('roles');

        return json_success(trans('common.created_success'), new AdminUserDetail($adminUser));
    }

    public function update(Request $request, AdminUser $adminUser)
    {
        $data = $request->validate([
            'name'     => 'required|string',
            'email'    => 'required|email:rfc|unique:admin_users,email,' . $adminUser->id,
            'password' => 'nullable|string',
            'locale'   => 'nullable|string',
            'roles'    => 'nullable|array',
        ]);

        $adminUser = AdminUserRepo::updateAdminUser($adminUser->id, $data);
        $adminUser->load('roles');

        return json_success(trans('common.updated_success'), new AdminUserDetail($adminUser));
    }

    public function destroy(AdminUser $adminUser)
    {
        try {
            AdminUserRepo::deleteAdminUser($adminUser->id);

            return json_success(trans('common.deleted_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }
}
