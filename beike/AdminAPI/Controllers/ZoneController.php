<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Models\Country;
use Beike\Models\Zone;
use Beike\Repositories\ZoneRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ZoneController
{
    public function index(Request $request)
    {
        $data = [
            'zones' => ZoneRepo::list($request->all()),
        ];

        return hook_filter('admin_api.zone.index.data', $data);
    }

    public function show(Request $request, Zone $zone)
    {
        $zone->load('country');

        return hook_filter('admin_api.zone.show.data', $zone);
    }

    public function store(Request $request): JsonResponse
    {
        $zone = ZoneRepo::create($request->only('country_id', 'name', 'code', 'sort_order', 'active'));
        hook_action('admin_api.zone.store.after', $zone);

        return json_success(trans('common.created_success'), $zone);
    }

    public function update(Request $request, Zone $zone): JsonResponse
    {
        try {
            $zone = ZoneRepo::update($zone->id, $request->only('country_id', 'name', 'code', 'sort_order', 'active'));
            $zone->load('country');
            hook_action('admin_api.zone.update.after', $zone);

            return json_success(trans('common.updated_success'), $zone);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(Request $request, Zone $zone): JsonResponse
    {
        ZoneRepo::delete($zone->id);
        hook_action('admin_api.zone.destroy.after', $zone);

        return json_success(trans('common.deleted_success'));
    }

    public function listByCountry(Request $request, Country $country): JsonResponse
    {
        $zones = ZoneRepo::listByCountry($country, (bool) $request->get('active', false));

        return json_success(trans('common.success'), ['zones' => $zones]);
    }
}
