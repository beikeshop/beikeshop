<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Repositories\SettingRepo;
use Beike\Services\DesignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DesignController
{
    public function home(Request $request)
    {
        $data = [
            'design_settings' => system_setting('base.design_setting', ['modules' => []]),
        ];

        return hook_filter('admin_api.design.home.data', $data);
    }

    public function updateHome(Request $request): JsonResponse
    {
        try {
            $content    = json_decode($request->getContent(), true) ?: [];
            $moduleData = DesignService::handleRequestModules($content);
            SettingRepo::storeValue('design_setting', $moduleData);

            hook_action('admin_api.design.home.update.after', $moduleData);

            return json_success(trans('common.updated_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function menu(Request $request)
    {
        $data = [
            'design_settings' => system_setting('base.menu_setting', []),
        ];

        return hook_filter('admin_api.design.menu.data', $data);
    }

    public function updateMenu(Request $request): JsonResponse
    {
        try {
            $content = json_decode($request->getContent(), true) ?: [];
            SettingRepo::storeValue('menu_setting', $content);

            hook_action('admin_api.design.menu.update.after', $content);

            return json_success(trans('common.updated_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function footer(Request $request)
    {
        $data = [
            'design_settings' => system_setting('base.footer_setting', []),
        ];

        return hook_filter('admin_api.design.footer.data', $data);
    }

    public function updateFooter(Request $request): JsonResponse
    {
        try {
            $content = json_decode($request->getContent(), true) ?: [];
            SettingRepo::storeValue('footer_setting', $content);

            hook_action('admin_api.design.footer.update.after', $content);

            return json_success(trans('common.updated_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }
}
