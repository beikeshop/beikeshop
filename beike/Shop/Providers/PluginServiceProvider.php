<?php

/**
 * PluginServiceProvider.php
 *
 * @copyright  2022 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2022-07-20 14:42:10
 * @modified   2022-07-20 14:42:10
 */

namespace Beike\Shop\Providers;

use Beike\Models\AdminUser;
use Beike\Plugin\Manager;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class PluginServiceProvider extends ServiceProvider
{
    private string $pluginBasePath = '';

    /**
     * Register the application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton('plugin', function () {
            return new Manager;
        });
    }

    /**
     * Bootstrap Plugin Service Provider
     * @throws Exception
     */
    public function boot()
    {
        if (! installed()) {
            return;
        }

        // 如果是 artisan migrate 命令行操作，则跳过
        if (app()->runningInConsole()) {
            $argv            = $_SERVER['argv'] ?? [];
            $migrateCommands = ['migrate', 'migrate:fresh', 'migrate:refresh', 'migrate:rollback'];
            if (isset($argv[1]) && in_array($argv[1], $migrateCommands)) {
                return;
            }
            // 命令行模式下需要手动加载设置，否则插件状态无法正确获取
            load_settings();
        }

        $manager              = app('plugin');
        $this->pluginBasePath = base_path('plugins');

        $allPlugins = $manager->getPlugins();
        foreach ($allPlugins as $plugin) {
            $pluginCode = $plugin->getDirname();
            $this->loadMigrations($pluginCode);
            $this->loadViews($pluginCode);
            $this->loadTranslations($pluginCode);
        }

        $enabledPlugins = $manager->getEnabledPlugins();
        $currentTheme   = system_setting('base.theme');

        foreach ($enabledPlugins as $plugin) {
            if ($plugin->type == 'theme' && $plugin->code != $currentTheme) {
                continue;
            }
            $pluginCode = $plugin->getDirname();
            $this->bootPlugin($plugin);
            $this->registerRoutes($pluginCode);
            $this->registerMiddleware($pluginCode);
            $this->loadDesignComponents($pluginCode);
            $this->registerCommands($plugin);
        }
    }

    /**
     * 调用插件 Bootstrap::boot()
     *
     * @param $plugin
     */
    private function bootPlugin($plugin)
    {
        $filePath   = $plugin->getBootFile();
        $pluginCode = $plugin->getDirname();
        if (file_exists($filePath)) {
            $className = "Plugin\\{$pluginCode}\\Bootstrap";
            if (method_exists($className, 'boot')) {
                try {
                    (new $className)->boot();
                } catch (\Throwable $e) {
                    Log::error('Plugin bootstrap failed', [
                        'plugin'  => $pluginCode,
                        'message' => $e->getMessage(),
                        'trace'   => $e->getTraceAsString(),
                    ]);
                }
            }
        }
    }

    /**
     * 加载插件数据库迁移脚本
     *
     * @param $pluginCode
     */
    private function loadMigrations($pluginCode)
    {
        $migrationPath = "{$this->pluginBasePath}/{$pluginCode}/Migrations";
        if (is_dir($migrationPath)) {
            $this->loadMigrationsFrom("{$migrationPath}");
        }
    }

    /**
     * Load and register for admin and shop
     *
     * @param $pluginCode
     */
    private function registerRoutes($pluginCode)
    {
        $this->registerAdminRoutes($pluginCode);
        $this->registerShopRoutes($pluginCode);
        $pluginBasePath = $this->pluginBasePath;
        $routePath      = "{$pluginBasePath}/{$pluginCode}/Routes/";

        if (is_dir($routePath)) {
            // 获取$adminRoutePath目录下除了admin.php和shop.php之外的所有扩展名为".php"的文件
            $excludeFiles = ['admin.php', 'shop.php'];
            $files        = glob($routePath . '*.php');
            foreach ($files as $file) {
                $fileName = basename($file);
                if (in_array($fileName, $excludeFiles)) {
                    continue;
                }
                $this->loadRoutesFrom($file);
            }
        }
    }

    /**
     * Register admin routes
     *
     * @param $pluginCode
     */
    private function registerAdminRoutes($pluginCode)
    {
        $pluginBasePath = $this->pluginBasePath;
        $adminRoutePath = "{$pluginBasePath}/{$pluginCode}/Routes/admin.php";
        if (file_exists($adminRoutePath)) {
            $adminName = admin_name();
            Route::prefix($adminName)
                ->name("{$adminName}.")
                ->middleware(['admin', 'admin_auth:' . AdminUser::AUTH_GUARD])
                ->group(function () use ($adminRoutePath) {
                    $this->loadRoutesFrom($adminRoutePath);
                });
        }
    }

    /**
     * Register shop routes
     *
     * @param $pluginCode
     */
    private function registerShopRoutes($pluginCode)
    {
        $pluginBasePath = $this->pluginBasePath;
        $shopRoutePath  = "{$pluginBasePath}/{$pluginCode}/Routes/shop.php";
        if (file_exists($shopRoutePath)) {
            Route::name('shop.')
                ->middleware('shop')
                ->group(function () use ($shopRoutePath) {
                    $this->loadRoutesFrom($shopRoutePath);
                });
        }
    }

    /**
     * 加载多语言
     */
    private function loadTranslations($pluginCode)
    {
        $pluginBasePath = $this->pluginBasePath;
        $this->loadTranslationsFrom("{$pluginBasePath}/{$pluginCode}/Lang", $pluginCode);
    }

    /**
     * 加载模板目录
     *
     * @param $pluginCode
     */
    private function loadViews($pluginCode)
    {
        $pluginViewPath = "{$this->pluginBasePath}/{$pluginCode}/Views";

        if (is_dir($pluginViewPath)) {
            $this->loadViewsFrom($pluginViewPath, $pluginCode);
        }
    }

    /**
     * 注册插件定义的中间件
     */
    private function registerMiddleware($pluginCode)
    {
        $pluginBasePath = $this->pluginBasePath;
        $middlewarePath = "{$pluginBasePath}/{$pluginCode}/Middleware";

        $router           = $this->app['router'];
        $shopMiddlewares  = $this->loadMiddlewares("$middlewarePath/Shop");
        $adminMiddlewares = $this->loadMiddlewares("$middlewarePath/Admin");

        if ($shopMiddlewares) {
            foreach ($shopMiddlewares as $shopMiddleware) {
                $router->pushMiddlewareToGroup('shop', $shopMiddleware);
            }
        }

        if ($adminMiddlewares) {
            foreach ($adminMiddlewares as $adminMiddleware) {
                $router->pushMiddlewareToGroup('admin', $adminMiddleware);
            }
        }
    }

    /**
     * 获取插件中间件
     * @param $path
     * @return array
     */
    private function loadMiddlewares($path): array
    {
        if (! file_exists($path)) {
            return [];
        }

        $middlewares = [];
        $files       = glob("$path/*");
        foreach ($files as $file) {
            $baseName      = basename($file, '.php');
            $namespacePath = 'Plugin' . dirname(str_replace($this->pluginBasePath, '', $file)) . '/';
            $className     = str_replace('/', '\\', $namespacePath . $baseName);

            if (class_exists($className)) {
                $middlewares[] = $className;
            }
        }

        return $middlewares;
    }

    /**
     * 加载插件内首页 page builder 相关组件
     *
     * @throws Exception
     */
    protected function loadDesignComponents($pluginCode)
    {
        $pluginBasePath = $this->pluginBasePath;
        $builderPath    = "{$pluginBasePath}/{$pluginCode}/Admin/View/DesignBuilders/";

        $builders = glob($builderPath . '*');
        foreach ($builders as $builder) {
            $builderName   = basename($builder, '.php');
            $aliasName     = Str::snake($builderName);
            $componentName = Str::studly($builderName);
            $classBaseName = "Plugin\\{$pluginCode}\\Admin\\View\\DesignBuilders\\{$componentName}";

            if (method_exists($classBaseName, 'registerDesignBuilder') && $classBaseName::registerDesignBuilder() === false) {
                continue;
            }

            if (! class_exists($classBaseName)) {
                throw new Exception("请先定义自定义模板类 {$classBaseName}");
            }

            $this->loadViewComponentsAs('editor', [
                $aliasName => $classBaseName,
            ]);
        }
    }

    /**
     * @throws Exception
     */
    private function registerCommands(mixed $plugin): void
    {
        if (is_dir($plugin->getPath() . '/Console/')) {
            $builders   = glob($plugin->getPath() . '/Console/' . '*');
            $pluginCode = $plugin->getDirname();
            foreach ($builders as $builder) {
                $builderName   = basename($builder, '.php');
                $componentName = Str::studly($builderName);
                $classBaseName = "Plugin\\{$pluginCode}\\Console\\{$componentName}";

                if (! class_exists($classBaseName)) {
                    throw new Exception("命令行类名不存在 {$classBaseName}");
                }

                $this->commands($classBaseName);
            }
        }
    }
}
