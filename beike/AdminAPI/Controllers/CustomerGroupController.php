<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Requests\CustomerGroupRequest;
use Beike\Admin\Http\Resources\CustomerGroupDetail;
use Beike\Admin\Services\CustomerGroupService;
use Beike\Models\CustomerGroup;
use Beike\Repositories\CustomerGroupRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerGroupController
{
    public function index(Request $request)
    {
        $customerGroups = CustomerGroupRepo::list();
        $data           = [
            'customer_groups' => CustomerGroupDetail::collection($customerGroups),
        ];

        return hook_filter('admin_api.customer_group.index.data', $data);
    }

    public function show(Request $request, CustomerGroup $customerGroup)
    {
        $customerGroup->load('description', 'descriptions');

        return hook_filter('admin_api.customer_group.show.data', $customerGroup);
    }

    public function store(CustomerGroupRequest $request): JsonResponse
    {
        try {
            $customerGroup = CustomerGroupService::create($request->all());
            $customerGroup->load('description', 'descriptions');
            hook_action('admin_api.customer_group.store.after', $customerGroup);

            return json_success(trans('common.created_success'), $customerGroup);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function update(CustomerGroupRequest $request, CustomerGroup $customerGroup): JsonResponse
    {
        try {
            $customerGroup = CustomerGroupService::update($customerGroup->id, $request->all());
            $customerGroup->load('description', 'descriptions');
            hook_action('admin_api.customer_group.update.after', $customerGroup);

            return json_success(trans('common.updated_success'), $customerGroup);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(Request $request, CustomerGroup $customerGroup): JsonResponse
    {
        try {
            CustomerGroupRepo::delete($customerGroup->id);
            hook_action('admin_api.customer_group.destroy.after', $customerGroup);

            return json_success(trans('common.deleted_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }
}
