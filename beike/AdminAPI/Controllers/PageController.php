<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Requests\PageRequest;
use Beike\Admin\Repositories\PageRepo;
use Beike\Models\Page;
use Beike\Repositories\PageRepo as BasePageRepo;
use Beike\Shop\Http\Resources\PageDetail;
use Illuminate\Http\Request;

class PageController
{
    /**
     * 文章列表
     *
     * @param Request $request
     * @return mixed
     */
    public function index(Request $request)
    {
        $requestData = $request->all();
        if (! isset($requestData['sort'])) {
            $requestData['sort'] = 'pages.updated_at';
        }
        $pageList = BasePageRepo::getBuilder($requestData)->paginate($requestData['per_page'] ?? 20);
        $pages    = PageDetail::collection($pageList);

        return hook_filter('admin_api.page.index.data', $pages);
    }

    /**
     * 文章详情
     *
     * @param Request $request
     * @param Page    $page
     * @return mixed
     */
    public function show(Request $request, Page $page)
    {
        $page->load('description', 'descriptions', 'category', 'products.description');

        $data = [
            'page'         => (new PageDetail($page))->jsonSerialize(),
            'descriptions' => PageRepo::getDescriptionsByLocale($page->id),
        ];

        return hook_filter('admin_api.page.show.data', $data);
    }

    /**
     * 创建文章
     *
     * @param PageRequest $request
     * @return mixed
     */
    public function store(PageRequest $request)
    {
        try {
            $requestData = $request->all();
            $page        = PageRepo::createOrUpdate($requestData);

            hook_action('admin_api.page.store.after', ['request_data' => $requestData, 'page' => $page]);

            return json_success(trans('common.created_success'), $page);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    /**
     * 更新文章
     *
     * @param PageRequest $request
     * @param Page        $page
     * @return mixed
     */
    public function update(PageRequest $request, Page $page)
    {
        try {
            $requestData       = $request->all();
            $requestData['id'] = $page->id;
            $page              = PageRepo::createOrUpdate($requestData);

            hook_action('admin_api.page.update.after', ['request_data' => $requestData, 'page' => $page]);

            return json_success(trans('common.updated_success'), $page);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    /**
     * 删除文章
     *
     * @param Request $request
     * @param Page    $page
     * @return mixed
     */
    public function destroy(Request $request, Page $page)
    {
        PageRepo::deleteById($page->id);

        hook_action('admin_api.page.destroy.after', $page->id);

        return json_success(trans('common.deleted_success'));
    }
}
