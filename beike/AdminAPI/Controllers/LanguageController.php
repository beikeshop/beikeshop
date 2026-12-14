<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Services\LanguageService;
use Beike\Models\Language;
use Beike\Repositories\LanguageRepo;
use Beike\Repositories\SettingRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LanguageController
{
    public function index(Request $request)
    {
        $data = [
            'languages'        => LanguageService::all(),
            'default_language' => system_setting('base.locale'),
        ];

        return hook_filter('admin_api.language.index.data', $data);
    }

    public function show(Request $request, Language $language)
    {
        return hook_filter('admin_api.language.show.data', $language);
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $language = LanguageService::create($request->only('name', 'code', 'locale', 'image', 'sort_order', 'active'));
            hook_action('admin_api.language.store.after', $language);

            return json_success(trans('common.created_success'), $language);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function update(Request $request, Language $language): JsonResponse
    {
        try {
            $language = LanguageRepo::update($language->id, $request->only('name', 'code', 'locale', 'image', 'sort_order', 'active'));
            hook_action('admin_api.language.update.after', $language);

            return json_success(trans('common.updated_success'), $language);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(Request $request, Language $language): JsonResponse
    {
        try {
            LanguageService::delete($language->id);
            hook_action('admin_api.language.destroy.after', $language);

            return json_success(trans('common.deleted_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function setDefault(Request $request, Language $language): JsonResponse
    {
        try {
            SettingRepo::storeValue('locale', $language->code);

            return json_success(trans('common.updated_success'), $language);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }
}
