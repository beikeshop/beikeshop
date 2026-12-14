<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Repositories\SettingRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DesignHeaderController
{
    public function index()
    {
        $headerSetting = system_setting('base.header_setting', []);
        if (! isset($headerSetting['header_ads'])) {
            $headerSetting['header_ads'] = [
                'active'   => 1,
                'bg_color' => '#333333',
                'color'    => '#ffffff',
                'items'    => [],
            ];
        }

        return hook_filter('admin_api.design.header.data', [
            'design_settings' => $headerSetting,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        try {
            $content = $request->all();
            SettingRepo::storeValue('header_setting', $content);

            hook_action('admin_api.design.header.update.after', $content);

            return json_success(trans('common.updated_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }
}
