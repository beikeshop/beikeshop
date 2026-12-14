<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Requests\PageCategoryRequest;
use Beike\Admin\Http\Resources\PageCategoryResource;
use Beike\Models\PageCategory;
use Beike\Repositories\PageCategoryRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PageCategoryController
{
    public function index(Request $request)
    {
        $pageCategories = PageCategoryRepo::getList($request->all());

        return hook_filter('admin_api.page_category.index.data', [
            'page_categories' => PageCategoryResource::collection($pageCategories),
        ]);
    }

    public function show(PageCategory $pageCategory)
    {
        $pageCategory->load(['descriptions', 'parent.description']);

        return hook_filter('admin_api.page_category.show.data', [
            'page_category' => $pageCategory,
            'descriptions'  => $pageCategory->descriptions->keyBy('locale'),
        ]);
    }

    public function store(PageCategoryRequest $request): JsonResponse
    {
        try {
            $pageCategory = PageCategoryRepo::createOrUpdate($request->all());

            return json_success(trans('common.created_success'), $pageCategory);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function update(PageCategoryRequest $request, PageCategory $pageCategory): JsonResponse
    {
        try {
            $requestData       = $request->all();
            $requestData['id'] = $pageCategory->id;
            $pageCategory      = PageCategoryRepo::createOrUpdate($requestData);

            return json_success(trans('common.updated_success'), $pageCategory);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(PageCategory $pageCategory): JsonResponse
    {
        PageCategoryRepo::deleteById($pageCategory->id);

        return json_success(trans('common.deleted_success'));
    }

    public function autocomplete(Request $request): JsonResponse
    {
        return json_success(trans('common.get_success'), PageCategoryRepo::autocomplete($request->get('name') ?? ''));
    }

    public function name(PageCategory $pageCategory): JsonResponse
    {
        return json_success(trans('common.get_success'), $pageCategory->description->title ?? '');
    }
}
