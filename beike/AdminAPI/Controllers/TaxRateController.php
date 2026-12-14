<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Requests\TaxRateRequest;
use Beike\Admin\Repositories\TaxRateRepo;
use Beike\Models\Region;
use Beike\Models\TaxRate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaxRateController
{
    public function index(Request $request)
    {
        $data = [
            'tax_rates' => TaxRateRepo::getList(),
            'regions'   => Region::all(),
        ];

        return hook_filter('admin_api.tax_rate.index.data', $data);
    }

    public function show(Request $request, TaxRate $taxRate)
    {
        $taxRate->load('region');

        return hook_filter('admin_api.tax_rate.show.data', $taxRate);
    }

    public function store(TaxRateRequest $request): JsonResponse
    {
        try {
            $taxRate = TaxRateRepo::createOrUpdate($request->all());
            $taxRate->load('region');
            hook_action('admin_api.tax_rate.store.after', $taxRate);

            return json_success(trans('common.created_success'), $taxRate);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function update(TaxRateRequest $request, TaxRate $taxRate): JsonResponse
    {
        try {
            $requestData       = $request->all();
            $requestData['id'] = $taxRate->id;
            $taxRate           = TaxRateRepo::createOrUpdate($requestData);
            $taxRate->load('region');
            hook_action('admin_api.tax_rate.update.after', $taxRate);

            return json_success(trans('common.updated_success'), $taxRate);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(Request $request, TaxRate $taxRate): JsonResponse
    {
        TaxRateRepo::deleteById($taxRate->id);
        hook_action('admin_api.tax_rate.destroy.after', $taxRate);

        return json_success(trans('common.deleted_success'));
    }
}
