<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Resources\AttributeDetailResource;
use Beike\Admin\Http\Resources\AttributeResource;
use Beike\Admin\Http\Resources\AttributeValueResource;
use Beike\Admin\Http\Resources\AutocompleteResource;
use Beike\Admin\Repositories\AttributeGroupRepo;
use Beike\Admin\Repositories\AttributeRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttributeController
{
    public function index()
    {
        $attributes = AttributeRepo::getList();

        return hook_filter('admin_api.attribute.index.data', [
            'attributes'       => AttributeResource::collection($attributes),
            'attribute_groups' => AttributeGroupRepo::getList(),
        ]);
    }

    public function show(int $id)
    {
        return hook_filter('admin_api.attribute.show.data', [
            'attribute'        => (new AttributeDetailResource(AttributeRepo::find($id)))->jsonSerialize(),
            'attribute_groups' => AttributeGroupRepo::getList(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $attribute = AttributeRepo::create($request->all());

            return json_success(trans('common.created_success'), $attribute);
        } catch (\Exception $e) {
            return json_fail($e->getMessage(), []);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $attribute = AttributeRepo::update($id, $request->all());

            return json_success(trans('common.updated_success'), $attribute);
        } catch (\Exception $e) {
            return json_fail($e->getMessage(), []);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            AttributeRepo::delete($id);

            return json_success(trans('common.deleted_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage(), []);
        }
    }

    public function storeValue(Request $request, int $id): JsonResponse
    {
        try {
            $item = AttributeRepo::createValue(array_merge($request->all(), ['attribute_id' => $id]));

            return json_success(trans('common.created_success'), new AttributeValueResource($item));
        } catch (\Exception $e) {
            return json_fail($e->getMessage(), []);
        }
    }

    public function updateValue(Request $request, int $id, int $valueId): JsonResponse
    {
        try {
            $item = AttributeRepo::updateValue($valueId, $request->all());

            return json_success(trans('common.updated_success'), new AttributeValueResource($item));
        } catch (\Exception $e) {
            return json_fail($e->getMessage(), []);
        }
    }

    public function destroyValue(int $id, int $valueId): JsonResponse
    {
        try {
            AttributeRepo::deleteValue($valueId);

            return json_success(trans('common.deleted_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage(), []);
        }
    }

    public function autocomplete(Request $request): JsonResponse
    {
        try {
            $items = AttributeRepo::autocomplete($request->get('name') ?? '');

            return json_success(trans('common.get_success'), AutocompleteResource::collection($items));
        } catch (\Exception $e) {
            return json_fail($e->getMessage(), []);
        }
    }

    public function autocompleteValue(Request $request, int $id): JsonResponse
    {
        try {
            $items = AttributeRepo::autocompleteValue($id, $request->get('name') ?? '');

            return json_success(trans('common.get_success'), AutocompleteResource::collection($items));
        } catch (\Exception $e) {
            return json_fail($e->getMessage(), []);
        }
    }
}
