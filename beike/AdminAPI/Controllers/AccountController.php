<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Resources\AdminUserDetail;
use Beike\Admin\Repositories\AdminUserRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController
{
    public function show()
    {
        $user = current_user();
        $user->load('roles');

        return hook_filter('admin_api.account.show.data', [
            'account' => new AdminUserDetail($user),
            'tokens'  => $user->tokens->pluck('token')->values(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = current_user();

        try {
            AdminUserRepo::updateAdminTokens($user->id, $request->only('tokens'));

            return json_success(trans('common.updated_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }
}
