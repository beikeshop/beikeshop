<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Resources\RmaDetail;
use Beike\Admin\Http\Resources\RmaHistoryDetail;
use Beike\Repositories\RmaRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RmaController
{
    public function index(Request $request)
    {
        $rmas = RmaRepo::list($request->only('name', 'email', 'telephone', 'product_name', 'sku', 'type', 'status'));

        return hook_filter('admin_api.rma.index.data', [
            'rmas'     => RmaDetail::collection($rmas),
            'statuses' => RmaRepo::getStatuses(),
            'types'    => RmaRepo::getTypes(),
        ]);
    }

    public function show(int $id)
    {
        $rma = RmaRepo::find($id);

        return hook_filter('admin_api.rma.show.data', [
            'rma'       => (new RmaDetail($rma))->jsonSerialize(),
            'histories' => RmaHistoryDetail::collection($rma->histories)->jsonSerialize(),
            'statuses'  => RmaRepo::getStatuses(),
            'types'     => RmaRepo::getTypes(),
        ]);
    }

    public function addHistory(Request $request, int $id): JsonResponse
    {
        try {
            RmaRepo::addHistory($id, $request->only('status', 'notify', 'comment'));
            $rma = RmaRepo::find($id);

            return json_success(trans('common.updated_success'), [
                'rma'       => (new RmaDetail($rma))->jsonSerialize(),
                'histories' => RmaHistoryDetail::collection($rma->histories)->jsonSerialize(),
                'statuses'  => RmaRepo::getStatuses(),
            ]);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(int $id): JsonResponse
    {
        RmaRepo::delete($id);

        return json_success(trans('common.deleted_success'));
    }
}
