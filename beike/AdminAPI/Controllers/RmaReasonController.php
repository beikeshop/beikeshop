<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Resources\RmaReasonDetail;
use Beike\Repositories\LanguageRepo;
use Beike\Repositories\RmaReasonRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RmaReasonController
{
    public function index(Request $request)
    {
        $rmaReasons = RmaReasonRepo::list($request->only('name'));

        return hook_filter('admin_api.rma_reason.index.data', [
            'languages'   => LanguageRepo::all(),
            'rma_reasons' => RmaReasonDetail::collection($rmaReasons),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $rmaReason = RmaReasonRepo::create($request->only('name'));

            return json_success(trans('common.created_success'), $rmaReason);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $rmaReason = RmaReasonRepo::update($id, $request->only('name'));

            return json_success(trans('common.updated_success'), $rmaReason);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(int $id): JsonResponse
    {
        RmaReasonRepo::delete($id);

        return json_success(trans('common.deleted_success'));
    }
}
