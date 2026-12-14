<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Resources\CountryResource;
use Beike\Models\Country;
use Beike\Repositories\CountryRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CountryController
{
    public function index(Request $request)
    {
        $countries = CountryRepo::list($request->all());
        $data      = [
            'countries'  => CountryResource::collection($countries),
            'continents' => CountryRepo::getContinents(),
        ];

        return hook_filter('admin_api.country.index.data', $data);
    }

    public function show(Request $request, Country $country)
    {
        return hook_filter('admin_api.country.show.data', new CountryResource($country));
    }

    public function store(Request $request): JsonResponse
    {
        $country = CountryRepo::create($request->all());
        hook_action('admin_api.country.store.after', $country);

        return json_success(trans('common.created_success'), $country);
    }

    public function update(Request $request, Country $country): JsonResponse
    {
        try {
            $country = CountryRepo::update($country->id, $request->all());
            hook_action('admin_api.country.update.after', $country);

            return json_success(trans('common.updated_success'), $country);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(Request $request, Country $country): JsonResponse
    {
        CountryRepo::delete($country->id);
        hook_action('admin_api.country.destroy.after', $country);

        return json_success(trans('common.deleted_success'));
    }
}
