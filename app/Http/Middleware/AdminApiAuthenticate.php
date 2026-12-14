<?php

/**
 * AdminAuthenticate.php
 *
 * @copyright  2023 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2023-04-20 14:44:54
 * @modified   2023-04-20 14:44:54
 */

namespace App\Http\Middleware;

use Beike\Models\AdminUser;
use Beike\Repositories\AdminUserTokenRepo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\UnauthorizedException;

class AdminApiAuthenticate
{
    public const ADMIN_API_PREFIX = 'admin_api.';

    /**
     * Handle an incoming request.
     *
     * @param Request  $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle(Request $request, \Closure $next)
    {
        $token = $request->header('token');
        if (empty($token)) {
            $token = $request->get('token');
        }

        $token = AdminUserTokenRepo::getAdminUserTokenByToken($token);
        if (empty($token)) {
            throw new UnauthorizedException(trans('customer.unauthorized_without_token'));
        }

        $adminUser = $token->adminUser;
        if (! $this->hasPermission($adminUser)) {
            throw new UnauthorizedException(trans('customer.unauthorized_without_permission'));
        }

        register('admin_user', $adminUser);

        return $next($request);
    }

    private function hasPermission(AdminUser $adminUser): bool
    {
        // $routeUri = Route::current()->uri();
        $routeName = Route::currentRouteName();

        $routePath = str_replace(self::ADMIN_API_PREFIX, '', $routeName);
        if ($routePath == 'me') {
            return true;
        }

        $permissionName = $this->mapPermissionByRoute($routePath);
        if (empty($permissionName)) {
            return false;
        }

        return $adminUser->can($permissionName);
    }

    private function mapPermissionByRoute($routePath): string
    {
        $maps = [
            'account.show'   => 'account_index',
            'account.update' => 'account_update',

            'admin_users.index'  => 'admin_users_index',
            'admin_users.show'   => 'admin_users_show',
            'admin_users.create' => 'admin_users_create',
            'admin_users.update' => 'admin_users_update',
            'admin_users.delete' => 'admin_users_delete',
            'admin_roles.index'  => 'admin_roles_index',
            'admin_roles.show'   => 'admin_roles_show',
            'admin_roles.create' => 'admin_roles_create',
            'admin_roles.update' => 'admin_roles_update',
            'admin_roles.delete' => 'admin_roles_delete',
            'attributes.index'               => 'attributes_index',
            'attributes.autocomplete'        => 'attributes_show',
            'attributes.show'                => 'attributes_show',
            'attributes.create'              => 'attributes_create',
            'attributes.update'              => 'attributes_update',
            'attributes.delete'              => 'attributes_delete',
            'attributes.values.autocomplete' => 'attributes_show',
            'attributes.values.create'       => 'attributes_update',
            'attributes.values.update'       => 'attributes_update',
            'attributes.values.delete'       => 'attributes_update',

            'categories.index'  => 'categories_index',
            'categories.show'   => 'categories_show',
            'categories.create' => 'categories_create',
            'categories.update' => 'categories_update',
            'categories.delete' => 'categories_delete',

            'countries.index'       => 'countries_index',
            'countries.show'        => 'countries_index',
            'countries.create'      => 'countries_create',
            'countries.update'      => 'countries_update',
            'countries.delete'      => 'countries_delete',
            'countries.zones.index' => 'zones_index',

            'currencies.index'       => 'currencies_index',
            'currencies.show'        => 'currencies_index',
            'currencies.create'      => 'currencies_create',
            'currencies.update'      => 'currencies_update',
            'currencies.delete'      => 'currencies_delete',
            'currencies.set_default' => 'currencies_update',

            'brands.index'  => 'brands_index',
            'brands.show'   => 'brands_show',
            'brands.create' => 'brands_create',
            'brands.update' => 'brands_update',
            'brands.delete' => 'brands_delete',

            'orders.index'           => 'orders_index',
            'orders.show'            => 'orders_show',
            'orders.update_status'   => 'orders_update_status',
            'orders.update_shipment' => 'orders_update_status',
            'orders.create_shipment' => 'orders_update_status',

            'products.index'  => 'products_index',
            'products.show'   => 'products_show',
            'products.create' => 'products_create',
            'products.update' => 'products_update',
            'products.delete' => 'products_delete',

            'pages.index'  => 'pages_index',
            'pages.show'   => 'pages_show',
            'pages.create' => 'pages_create',
            'pages.update' => 'pages_update',
            'pages.delete' => 'pages_delete',
            'page_categories.index'        => 'page_categories_index',
            'page_categories.autocomplete' => 'page_categories_index',
            'page_categories.show'         => 'page_categories_show',
            'page_categories.name'         => 'page_categories_show',
            'page_categories.create'       => 'page_categories_create',
            'page_categories.update'       => 'page_categories_update',
            'page_categories.delete'       => 'page_categories_delete',

            'customers.index'  => 'customers_index',
            'customers.show'   => 'customers_show',
            'customers.create' => 'customers_create',
            'customers.update' => 'customers_update',
            'customers.delete' => 'customers_delete',

            'customers.addresses.index'  => 'customers_show',
            'customers.addresses.show'   => 'customers_show',
            'customers.addresses.create' => 'customers_update',
            'customers.addresses.update' => 'customers_update',
            'customers.addresses.delete' => 'customers_update',

            'customer_groups.index'  => 'customer_groups_index',
            'customer_groups.show'   => 'customer_groups_index',
            'customer_groups.create' => 'customer_groups_create',
            'customer_groups.update' => 'customer_groups_update',
            'customer_groups.delete' => 'customer_groups_delete',

            'design.home.index'    => 'design_index',
            'design.home.update'   => 'design_update',
            'design.header.index'  => 'design_index',
            'design.header.update' => 'design_update',
            'design.menu.index'    => 'design_menu_index',
            'design.menu.update'   => 'design_menu_update',
            'design.footer.index'  => 'design_footer_index',
            'design.footer.update' => 'design_footer_update',
            'file_manager.index'              => 'file_manager_index',
            'file_manager.files'              => 'file_manager_index',
            'file_manager.directories'        => 'file_manager_index',
            'file_manager.directories.create' => 'file_manager_create',
            'file_manager.upload'             => 'file_manager_create',
            'file_manager.rename'             => 'file_manager_update',
            'file_manager.files.delete'       => 'file_manager_delete',
            'file_manager.directories.delete' => 'file_manager_delete',
            'file_manager.move_directories'   => 'file_manager_update',
            'file_manager.move_files'         => 'file_manager_update',

            'languages.index'       => 'languages_index',
            'languages.show'        => 'languages_index',
            'languages.create'      => 'languages_create',
            'languages.update'      => 'languages_update',
            'languages.delete'      => 'languages_delete',
            'languages.set_default' => 'languages_update',

            'settings.index'  => 'settings_index',
            'settings.update' => 'settings_update',
            'settings.basic.index'                 => 'settings_index',
            'settings.basic.update'                => 'settings_update',
            'settings.store.index'                 => 'settings_index',
            'settings.store.update'                => 'settings_update',
            'settings.checkout.index'              => 'settings_index',
            'settings.checkout.update'             => 'settings_update',
            'settings.picture.index'               => 'settings_index',
            'settings.picture.update'              => 'settings_update',
            'settings.mail.index'                  => 'settings_index',
            'settings.mail.update'                 => 'settings_update',
            'settings.express.index'               => 'settings_index',
            'settings.express.update'              => 'settings_update',
            'settings.ai.index'                    => 'settings_index',
            'settings.ai.update'                   => 'settings_update',
            'settings.ucp_auth.index'              => 'settings_index',
            'settings.ucp_auth.update'             => 'settings_update',
            'settings.system_authorization.index'  => 'settings_index',
            'settings.system_authorization.update' => 'settings_update',
            'settings.store_token'                 => 'settings_update',
            'settings.fetch_signature_secret'      => 'settings_update',
            'settings.signature_secret_status'     => 'settings_index',

            'regions.index'  => 'regions_index',
            'regions.show'   => 'regions_show',
            'regions.create' => 'regions_create',
            'regions.update' => 'regions_update',
            'regions.delete' => 'regions_delete',
            'rmas.index'       => 'rmas_index',
            'rmas.show'        => 'rmas_show',
            'rmas.add_history' => 'rmas_update',
            'rmas.delete'      => 'rmas_delete',
            'rma_reasons.index'  => 'rma_reasons_index',
            'rma_reasons.create' => 'rma_reasons_create',
            'rma_reasons.update' => 'rma_reasons_update',
            'rma_reasons.delete' => 'rma_reasons_delete',

            'tax_classes.index'  => 'tax_classes_index',
            'tax_classes.show'   => 'tax_classes_index',
            'tax_classes.create' => 'tax_classes_create',
            'tax_classes.update' => 'tax_classes_update',
            'tax_classes.delete' => 'tax_classes_delete',

            'tax_rates.index'  => 'tax_rates_index',
            'tax_rates.show'   => 'tax_rates_index',
            'tax_rates.create' => 'tax_rates_create',
            'tax_rates.update' => 'tax_rates_update',
            'tax_rates.delete' => 'tax_rates_delete',

            'themes.index'  => 'theme_index',
            'themes.update' => 'theme_update',

            'mail_logs.index'      => 'mail_logs_index',
            'mail_logs.statistics' => 'mail_logs_index',
            'mail_logs.show'       => 'mail_logs_show',
            'mail_logs.delete'     => 'mail_logs_delete',
            'mail_logs.batch'      => 'mail_logs_delete',
            'mail_logs.cleanup'    => 'mail_logs_delete',
            'mail_logs.resend'     => 'mail_logs_update',

            'mcp_api_keys.index'      => 'ai_config_manage',
            'mcp_api_keys.tools'      => 'ai_config_manage',
            'mcp_api_keys.show'       => 'ai_config_manage',
            'mcp_api_keys.create'     => 'ai_config_manage',
            'mcp_api_keys.update'     => 'ai_config_manage',
            'mcp_api_keys.delete'     => 'ai_config_manage',
            'mcp_api_keys.deactivate' => 'ai_config_manage',

            'zones.index'  => 'zones_index',
            'zones.show'   => 'zones_index',
            'zones.create' => 'zones_create',
            'zones.update' => 'zones_update',
            'zones.delete' => 'zones_delete',
        ];

        return $maps[$routePath] ?? '';
    }
}
