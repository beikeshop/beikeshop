<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Repositories\TaxClassRepo;
use Beike\Models\TaxClass;
use Beike\Models\TaxRate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaxClassController
{
    public function index(Request $request)
    {
        $data = [
            'tax_classes'   => TaxClassRepo::getList(),
            'all_tax_rates' => TaxRate::all(),
            'bases'         => TaxClassRepo::BASE_TYPES,
        ];

        return hook_filter('admin_api.tax_class.index.data', $data);
    }

    public function show(Request $request, TaxClass $taxClass)
    {
        $taxClass->load('taxRates.region', 'taxRules');

        return hook_filter('admin_api.tax_class.show.data', $taxClass);
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $taxClass = TaxClassRepo::createOrUpdate($request->all());
            hook_action('admin_api.tax_class.store.after', $taxClass);

            return json_success(trans('common.created_success'), $taxClass);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function update(Request $request, TaxClass $taxClass): JsonResponse
    {
        try {
            $requestData       = $request->all();
            $requestData['id'] = $taxClass->id;
            $taxClass          = TaxClassRepo::createOrUpdate($requestData);
            hook_action('admin_api.tax_class.update.after', $taxClass);

            return json_success(trans('common.updated_success'), $taxClass);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(Request $request, TaxClass $taxClass): JsonResponse
    {
        TaxClassRepo::deleteById($taxClass->id);
        hook_action('admin_api.tax_class.destroy.after', $taxClass);

        return json_success(trans('common.deleted_success'));
    }
}
