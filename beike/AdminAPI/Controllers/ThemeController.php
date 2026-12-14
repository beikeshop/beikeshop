<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Repositories\PluginRepo;
use Beike\Repositories\SettingRepo;
use Database\Seeders\ThemeSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ThemeController
{
    public function index(Request $request)
    {
        $currentTheme = system_setting('base.theme');
        $themes       = [
            [
                'name'   => trans('admin/theme.theme_name'),
                'code'   => 'default',
                'demo'   => true,
                'image'  => image_origin('image/default-theme.webp'),
                'status' => $currentTheme == 'default',
            ],
        ];

        foreach (PluginRepo::getEnabledThemes() as $theme) {
            $themeCode = $theme->code;
            $plugin    = $theme->plugin;
            $imagePath = $plugin->theme ?? 'image/theme.jpg';
            $themes[]  = [
                'name'   => $plugin->getLocaleName(),
                'code'   => $themeCode,
                'demo'   => true,
                'image'  => plugin_asset($themeCode, $imagePath),
                'status' => $currentTheme == $themeCode,
            ];
        }

        return hook_filter('admin_api.theme.index.data', [
            'current_theme' => $currentTheme,
            'themes'        => $themes,
        ]);
    }

    public function update(Request $request, string $code): JsonResponse
    {
        try {
            if ($request->get('import_demo')) {
                if ($code == 'default') {
                    (new ThemeSeeder)->run();
                } else {
                    $plugin = plugin($code);
                    if ($plugin) {
                        PluginRepo::runSeeder($plugin);
                    }
                }
            }

            SettingRepo::update('system', 'base', ['theme' => $code]);

            return json_success(trans('common.success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }
}
