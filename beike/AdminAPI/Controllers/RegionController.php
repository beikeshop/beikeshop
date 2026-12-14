<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Repositories\RegionRepo;
use Beike\Models\Region;
use Beike\Repositories\CountryRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegionController
{
    public function index()
    {
        return hook_filter('admin_api.region.index.data', [
            'regions'   => RegionRepo::getList(),
            'countries' => CountryRepo::all(),
            'continents' => CountryRepo::getContinents(),
        ]);
    }

    public function show(Region $region)
    {
        $region->load(['regionZones.country', 'regionZones.zone']);

        return hook_filter('admin_api.region.show.data', $region);
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $region = RegionRepo::createOrUpdate($request->all());
            $region->load(['regionZones.country', 'regionZones.zone']);

            return json_success(trans('common.created_success'), $region);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function update(Request $request, Region $region): JsonResponse
    {
        try {
            $requestData       = $request->all();
            $requestData['id'] = $region->id;
            $region            = RegionRepo::createOrUpdate($requestData);
            $region->load(['regionZones.country', 'regionZones.zone']);

            return json_success(trans('common.updated_success'), $region);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(Region $region): JsonResponse
    {
        RegionRepo::deleteById($region->id);

        return json_success(trans('common.deleted_success'));
    }
}
