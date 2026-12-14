<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Requests\CustomerRequest;
use Beike\Admin\Http\Resources\CustomerResource;
use Beike\Admin\Services\CustomerService;
use Beike\Models\Customer;
use Beike\Repositories\CustomerGroupRepo;
use Beike\Repositories\CustomerRepo;
use Illuminate\Http\Request;

class CustomerController
{
    /**
     * 客户列表
     *
     * @param Request $request
     * @return mixed
     */
    public function index(Request $request)
    {
        $customers = CustomerRepo::list($request->only(['name', 'email', 'status', 'from', 'customer_group_id']));

        $data = [
            'customers'       => CustomerResource::collection($customers),
            'customer_groups' => CustomerGroupRepo::list(),
            'statuses'        => CustomerRepo::getStatuses(),
        ];

        return hook_filter('admin_api.customer.index.data', $data);
    }

    /**
     * 客户详情
     *
     * @param Request  $request
     * @param Customer $customer
     * @return mixed
     */
    public function show(Request $request, Customer $customer)
    {
        $customer->load('customerGroup.description', 'addresses');

        $data = [
            'customer' => (new CustomerResource($customer))->jsonSerialize(),
        ];

        return hook_filter('admin_api.customer.show.data', $data);
    }

    /**
     * 创建客户
     *
     * @param CustomerRequest $request
     * @return mixed
     */
    public function store(CustomerRequest $request)
    {
        try {
            $requestData = $request->all();

            hook_action('admin_api.customer.store.before', ['request_data' => $requestData]);

            $customer = CustomerService::create($requestData);

            hook_action('admin_api.customer.store.after', ['customer_id' => $customer->id, 'request_data' => $requestData]);

            return json_success(trans('common.created_success'), new CustomerResource($customer));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    /**
     * 更新客户
     *
     * @param CustomerRequest $request
     * @param Customer        $customer
     * @return mixed
     */
    public function update(CustomerRequest $request, Customer $customer)
    {
        try {
            $requestData = $request->all();
            $password    = $requestData['password'] ?? '';
            if (empty($password)) {
                unset($requestData['password']);
            } else {
                $requestData['last_password_changed_at'] = now();
            }

            hook_action('admin_api.customer.update.before', ['customer_id' => $customer->id, 'request_data' => $requestData]);

            CustomerRepo::update($customer->id, $requestData);
            $customer->refresh();

            hook_action('admin_api.customer.update.after', ['customer_id' => $customer->id, 'request_data' => $requestData]);

            return json_success(trans('common.updated_success'), new CustomerResource($customer));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    /**
     * 删除客户
     *
     * @param Request  $request
     * @param Customer $customer
     * @return mixed
     */
    public function destroy(Request $request, Customer $customer)
    {
        CustomerRepo::delete($customer->id);

        hook_action('admin_api.customer.destroy.after', $customer->id);

        return json_success(trans('common.deleted_success'));
    }
}
