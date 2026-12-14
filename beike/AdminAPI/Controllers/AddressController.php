<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Resources\AddressResource;
use Beike\Admin\Services\AddressService;
use Beike\Models\Address;
use Beike\Models\Customer;
use Beike\Repositories\AddressRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController
{
    public function index(Request $request, Customer $customer)
    {
        $addresses = AddressRepo::listByCustomer($customer);
        $data      = [
            'addresses' => AddressResource::collection($addresses),
        ];

        return hook_filter('admin_api.address.index.data', $data);
    }

    public function show(Request $request, Customer $customer, Address $address)
    {
        if ($address->customer_id !== $customer->id) {
            return json_fail(trans('common.error'));
        }

        $address->load('country');

        return hook_filter('admin_api.address.show.data', new AddressResource($address));
    }

    public function store(Request $request, Customer $customer): JsonResponse
    {
        try {
            $address = AddressService::addForCustomer($customer->id, $request->all());
            hook_action('admin_api.address.store.after', $address);

            return json_success(trans('common.created_success'), $address);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function update(Request $request, Customer $customer, Address $address): JsonResponse
    {
        try {
            if ($address->customer_id !== $customer->id) {
                return json_fail(trans('common.error'));
            }

            $address = AddressService::update($address->id, $request->all());
            hook_action('admin_api.address.update.after', $address);

            return json_success(trans('common.updated_success'), $address);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(Request $request, Customer $customer, Address $address): JsonResponse
    {
        if ($address->customer_id !== $customer->id) {
            return json_fail(trans('common.error'));
        }

        AddressRepo::delete($address->id);
        hook_action('admin_api.address.destroy.after', $address);

        return json_success(trans('common.deleted_success'));
    }
}
