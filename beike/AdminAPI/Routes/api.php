<?php

/**
 * api.php
 *
 * @copyright  2023 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2023-04-11 17:36:05
 * @modified   2023-04-11 17:36:05
 */

use Beike\AdminAPI\Controllers as AdminController;
use Illuminate\Support\Facades\Route;

// Admin API controllers
Route::prefix('admin_api')
    ->middleware(['admin_api'])
    ->name('admin_api.')
    ->group(function () {
        Route::get('brands', [AdminController\BrandController::class, 'index'])->name('brands.index');
        Route::get('brands/{brand}', [AdminController\BrandController::class, 'show'])->name('brands.show');
        Route::post('brands', [AdminController\BrandController::class, 'store'])->name('brands.create');
        Route::put('brands/{brand}', [AdminController\BrandController::class, 'update'])->name('brands.update');
        Route::delete('brands/{brand}', [AdminController\BrandController::class, 'destroy'])->name('brands.delete');

        Route::get('categories', [AdminController\CategoryController::class, 'index'])->name('categories.index');
        Route::get('categories/{category}', [AdminController\CategoryController::class, 'show'])->name('categories.show');
        Route::post('categories', [AdminController\CategoryController::class, 'store'])->name('categories.create');
        Route::put('categories/{category}', [AdminController\CategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [AdminController\CategoryController::class, 'destroy'])->name('categories.delete');

        Route::get('countries', [AdminController\CountryController::class, 'index'])->name('countries.index');
        Route::get('countries/{country}', [AdminController\CountryController::class, 'show'])->name('countries.show');
        Route::post('countries', [AdminController\CountryController::class, 'store'])->name('countries.create');
        Route::put('countries/{country}', [AdminController\CountryController::class, 'update'])->name('countries.update');
        Route::delete('countries/{country}', [AdminController\CountryController::class, 'destroy'])->name('countries.delete');
        Route::get('countries/{country}/zones', [AdminController\ZoneController::class, 'listByCountry'])->name('countries.zones.index');

        Route::get('currencies', [AdminController\CurrencyController::class, 'index'])->name('currencies.index');
        Route::get('currencies/{currency}', [AdminController\CurrencyController::class, 'show'])->name('currencies.show');
        Route::post('currencies', [AdminController\CurrencyController::class, 'store'])->name('currencies.create');
        Route::put('currencies/{currency}', [AdminController\CurrencyController::class, 'update'])->name('currencies.update');
        Route::delete('currencies/{currency}', [AdminController\CurrencyController::class, 'destroy'])->name('currencies.delete');
        Route::put('currencies/{currency}/default', [AdminController\CurrencyController::class, 'setDefault'])->name('currencies.set_default');

        Route::get('me', [AdminController\UserController::class, 'me'])->name('me');
        Route::get('account', [AdminController\AccountController::class, 'show'])->name('account.show');
        Route::put('account', [AdminController\AccountController::class, 'update'])->name('account.update');
        Route::get('admin_roles', [AdminController\AdminRoleController::class, 'index'])->name('admin_roles.index');
        Route::get('admin_roles/{roleId}', [AdminController\AdminRoleController::class, 'show'])->name('admin_roles.show');
        Route::post('admin_roles', [AdminController\AdminRoleController::class, 'store'])->name('admin_roles.create');
        Route::put('admin_roles/{roleId}', [AdminController\AdminRoleController::class, 'update'])->name('admin_roles.update');
        Route::delete('admin_roles/{roleId}', [AdminController\AdminRoleController::class, 'destroy'])->name('admin_roles.delete');

        Route::get('admin_users', [AdminController\AdminUserController::class, 'index'])->name('admin_users.index');
        Route::get('admin_users/{adminUser}', [AdminController\AdminUserController::class, 'show'])->name('admin_users.show');
        Route::post('admin_users', [AdminController\AdminUserController::class, 'store'])->name('admin_users.create');
        Route::put('admin_users/{adminUser}', [AdminController\AdminUserController::class, 'update'])->name('admin_users.update');
        Route::delete('admin_users/{adminUser}', [AdminController\AdminUserController::class, 'destroy'])->name('admin_users.delete');
        Route::get('attributes', [AdminController\AttributeController::class, 'index'])->name('attributes.index');
        Route::get('attributes/autocomplete', [AdminController\AttributeController::class, 'autocomplete'])->name('attributes.autocomplete');
        Route::get('attributes/{id}', [AdminController\AttributeController::class, 'show'])->name('attributes.show');
        Route::post('attributes', [AdminController\AttributeController::class, 'store'])->name('attributes.create');
        Route::put('attributes/{id}', [AdminController\AttributeController::class, 'update'])->name('attributes.update');
        Route::delete('attributes/{id}', [AdminController\AttributeController::class, 'destroy'])->name('attributes.delete');
        Route::get('attributes/{id}/values/autocomplete', [AdminController\AttributeController::class, 'autocompleteValue'])->name('attributes.values.autocomplete');
        Route::post('attributes/{id}/values', [AdminController\AttributeController::class, 'storeValue'])->name('attributes.values.create');
        Route::put('attributes/{id}/values/{valueId}', [AdminController\AttributeController::class, 'updateValue'])->name('attributes.values.update');
        Route::delete('attributes/{id}/values/{valueId}', [AdminController\AttributeController::class, 'destroyValue'])->name('attributes.values.delete');

        Route::get('orders', [AdminController\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [AdminController\OrderController::class, 'show'])->name('orders.show');
        Route::put('orders/{order}/status', [AdminController\OrderController::class, 'updateStatus'])->name('orders.update_status');
        Route::put('orders/{order}/shipments/{shipment}', [AdminController\OrderController::class, 'updateShipment'])->name('orders.update_shipment');
        Route::post('orders/{order}/shipments', [AdminController\OrderController::class, 'createShipment'])->name('orders.create_shipment');

        Route::get('products', [AdminController\ProductController::class, 'index'])->name('products.index');
        Route::get('products/{product}', [AdminController\ProductController::class, 'show'])->name('products.show');
        Route::post('products', [AdminController\ProductController::class, 'store'])->name('products.create');
        Route::put('products/{product}', [AdminController\ProductController::class, 'update'])->name('products.update');
        Route::delete('products/{product}', [AdminController\ProductController::class, 'destroy'])->name('products.delete');

        Route::get('pages', [AdminController\PageController::class, 'index'])->name('pages.index');
        Route::get('pages/{page}', [AdminController\PageController::class, 'show'])->name('pages.show');
        Route::post('pages', [AdminController\PageController::class, 'store'])->name('pages.create');
        Route::put('pages/{page}', [AdminController\PageController::class, 'update'])->name('pages.update');
        Route::delete('pages/{page}', [AdminController\PageController::class, 'destroy'])->name('pages.delete');

        Route::get('customers', [AdminController\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{customer}', [AdminController\CustomerController::class, 'show'])->name('customers.show');
        Route::post('customers', [AdminController\CustomerController::class, 'store'])->name('customers.create');
        Route::put('customers/{customer}', [AdminController\CustomerController::class, 'update'])->name('customers.update');
        Route::delete('customers/{customer}', [AdminController\CustomerController::class, 'destroy'])->name('customers.delete');

        Route::get('customers/{customer}/addresses', [AdminController\AddressController::class, 'index'])->name('customers.addresses.index');
        Route::get('customers/{customer}/addresses/{address}', [AdminController\AddressController::class, 'show'])->name('customers.addresses.show');
        Route::post('customers/{customer}/addresses', [AdminController\AddressController::class, 'store'])->name('customers.addresses.create');
        Route::put('customers/{customer}/addresses/{address}', [AdminController\AddressController::class, 'update'])->name('customers.addresses.update');
        Route::delete('customers/{customer}/addresses/{address}', [AdminController\AddressController::class, 'destroy'])->name('customers.addresses.delete');

        Route::get('design/home', [AdminController\DesignController::class, 'home'])->name('design.home.index');
        Route::put('design/home', [AdminController\DesignController::class, 'updateHome'])->name('design.home.update');
        Route::get('design/header', [AdminController\DesignHeaderController::class, 'index'])->name('design.header.index');
        Route::put('design/header', [AdminController\DesignHeaderController::class, 'update'])->name('design.header.update');
        Route::get('design/menu', [AdminController\DesignController::class, 'menu'])->name('design.menu.index');
        Route::put('design/menu', [AdminController\DesignController::class, 'updateMenu'])->name('design.menu.update');
        Route::get('design/footer', [AdminController\DesignController::class, 'footer'])->name('design.footer.index');
        Route::put('design/footer', [AdminController\DesignController::class, 'updateFooter'])->name('design.footer.update');
        Route::get('file_manager', [AdminController\FileManagerController::class, 'index'])->name('file_manager.index');
        Route::get('file_manager/files', [AdminController\FileManagerController::class, 'files'])->name('file_manager.files');
        Route::get('file_manager/directories', [AdminController\FileManagerController::class, 'directories'])->name('file_manager.directories');
        Route::post('file_manager/directories', [AdminController\FileManagerController::class, 'createDirectory'])->name('file_manager.directories.create');
        Route::post('file_manager/upload', [AdminController\FileManagerController::class, 'upload'])->name('file_manager.upload');
        Route::post('file_manager/rename', [AdminController\FileManagerController::class, 'rename'])->name('file_manager.rename');
        Route::delete('file_manager/files', [AdminController\FileManagerController::class, 'destroyFiles'])->name('file_manager.files.delete');
        Route::delete('file_manager/directories', [AdminController\FileManagerController::class, 'destroyDirectories'])->name('file_manager.directories.delete');
        Route::post('file_manager/move_directories', [AdminController\FileManagerController::class, 'moveDirectories'])->name('file_manager.move_directories');
        Route::post('file_manager/move_files', [AdminController\FileManagerController::class, 'moveFiles'])->name('file_manager.move_files');

        Route::get('customer_groups', [AdminController\CustomerGroupController::class, 'index'])->name('customer_groups.index');
        Route::get('customer_groups/{customerGroup}', [AdminController\CustomerGroupController::class, 'show'])->name('customer_groups.show');
        Route::post('customer_groups', [AdminController\CustomerGroupController::class, 'store'])->name('customer_groups.create');
        Route::put('customer_groups/{customerGroup}', [AdminController\CustomerGroupController::class, 'update'])->name('customer_groups.update');
        Route::delete('customer_groups/{customerGroup}', [AdminController\CustomerGroupController::class, 'destroy'])->name('customer_groups.delete');

        Route::get('languages', [AdminController\LanguageController::class, 'index'])->name('languages.index');
        Route::get('languages/{language}', [AdminController\LanguageController::class, 'show'])->name('languages.show');
        Route::post('languages', [AdminController\LanguageController::class, 'store'])->name('languages.create');
        Route::put('languages/{language}', [AdminController\LanguageController::class, 'update'])->name('languages.update');
        Route::delete('languages/{language}', [AdminController\LanguageController::class, 'destroy'])->name('languages.delete');
        Route::put('languages/{language}/default', [AdminController\LanguageController::class, 'setDefault'])->name('languages.set_default');

        Route::get('settings', [AdminController\SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [AdminController\SettingController::class, 'update'])->name('settings.update');
        Route::get('settings/basic', [AdminController\SettingController::class, 'basic'])->name('settings.basic.index');
        Route::put('settings/basic', [AdminController\SettingController::class, 'updateBasic'])->name('settings.basic.update');
        Route::get('settings/store', [AdminController\SettingController::class, 'store'])->name('settings.store.index');
        Route::put('settings/store', [AdminController\SettingController::class, 'updateStore'])->name('settings.store.update');
        Route::get('settings/checkout', [AdminController\SettingController::class, 'checkout'])->name('settings.checkout.index');
        Route::put('settings/checkout', [AdminController\SettingController::class, 'updateCheckout'])->name('settings.checkout.update');
        Route::get('settings/picture', [AdminController\SettingController::class, 'picture'])->name('settings.picture.index');
        Route::put('settings/picture', [AdminController\SettingController::class, 'updatePicture'])->name('settings.picture.update');
        Route::get('settings/mail', [AdminController\SettingController::class, 'mail'])->name('settings.mail.index');
        Route::put('settings/mail', [AdminController\SettingController::class, 'updateMail'])->name('settings.mail.update');
        Route::get('settings/express', [AdminController\SettingController::class, 'express'])->name('settings.express.index');
        Route::put('settings/express', [AdminController\SettingController::class, 'updateExpress'])->name('settings.express.update');
        Route::get('settings/ai', [AdminController\SettingController::class, 'ai'])->name('settings.ai.index');
        Route::put('settings/ai', [AdminController\SettingController::class, 'updateAi'])->name('settings.ai.update');
        Route::get('settings/ucp_auth', [AdminController\SettingController::class, 'ucpAuth'])->name('settings.ucp_auth.index');
        Route::put('settings/ucp_auth', [AdminController\SettingController::class, 'updateUcpAuth'])->name('settings.ucp_auth.update');
        Route::get('settings/system_authorization', [AdminController\SettingController::class, 'systemAuthorization'])->name('settings.system_authorization.index');
        Route::put('settings/system_authorization', [AdminController\SettingController::class, 'updateSystemAuthorization'])->name('settings.system_authorization.update');
        Route::post('settings/store_token', [AdminController\SettingController::class, 'storeDeveloperToken'])->name('settings.store_token');
        Route::post('settings/fetch_signature_secret', [AdminController\SettingController::class, 'fetchSignatureSecret'])->name('settings.fetch_signature_secret');
        Route::get('settings/signature_secret_status', [AdminController\SettingController::class, 'getSignatureSecretStatus'])->name('settings.signature_secret_status');
        Route::get('page_categories', [AdminController\PageCategoryController::class, 'index'])->name('page_categories.index');
        Route::get('page_categories/autocomplete', [AdminController\PageCategoryController::class, 'autocomplete'])->name('page_categories.autocomplete');
        Route::get('page_categories/{pageCategory}', [AdminController\PageCategoryController::class, 'show'])->name('page_categories.show');
        Route::get('page_categories/{pageCategory}/name', [AdminController\PageCategoryController::class, 'name'])->name('page_categories.name');
        Route::post('page_categories', [AdminController\PageCategoryController::class, 'store'])->name('page_categories.create');
        Route::put('page_categories/{pageCategory}', [AdminController\PageCategoryController::class, 'update'])->name('page_categories.update');
        Route::delete('page_categories/{pageCategory}', [AdminController\PageCategoryController::class, 'destroy'])->name('page_categories.delete');

        Route::get('regions', [AdminController\RegionController::class, 'index'])->name('regions.index');
        Route::get('regions/{region}', [AdminController\RegionController::class, 'show'])->name('regions.show');
        Route::post('regions', [AdminController\RegionController::class, 'store'])->name('regions.create');
        Route::put('regions/{region}', [AdminController\RegionController::class, 'update'])->name('regions.update');
        Route::delete('regions/{region}', [AdminController\RegionController::class, 'destroy'])->name('regions.delete');
        Route::get('rmas', [AdminController\RmaController::class, 'index'])->name('rmas.index');
        Route::get('rmas/{id}', [AdminController\RmaController::class, 'show'])->name('rmas.show');
        Route::post('rmas/history/{id}', [AdminController\RmaController::class, 'addHistory'])->name('rmas.add_history');
        Route::delete('rmas/{id}', [AdminController\RmaController::class, 'destroy'])->name('rmas.delete');
        Route::get('rma_reasons', [AdminController\RmaReasonController::class, 'index'])->name('rma_reasons.index');
        Route::post('rma_reasons', [AdminController\RmaReasonController::class, 'store'])->name('rma_reasons.create');
        Route::put('rma_reasons/{id}', [AdminController\RmaReasonController::class, 'update'])->name('rma_reasons.update');
        Route::delete('rma_reasons/{id}', [AdminController\RmaReasonController::class, 'destroy'])->name('rma_reasons.delete');

        Route::get('tax_classes', [AdminController\TaxClassController::class, 'index'])->name('tax_classes.index');
        Route::get('tax_classes/{taxClass}', [AdminController\TaxClassController::class, 'show'])->name('tax_classes.show');
        Route::post('tax_classes', [AdminController\TaxClassController::class, 'store'])->name('tax_classes.create');
        Route::put('tax_classes/{taxClass}', [AdminController\TaxClassController::class, 'update'])->name('tax_classes.update');
        Route::delete('tax_classes/{taxClass}', [AdminController\TaxClassController::class, 'destroy'])->name('tax_classes.delete');

        Route::get('tax_rates', [AdminController\TaxRateController::class, 'index'])->name('tax_rates.index');
        Route::get('tax_rates/{taxRate}', [AdminController\TaxRateController::class, 'show'])->name('tax_rates.show');
        Route::post('tax_rates', [AdminController\TaxRateController::class, 'store'])->name('tax_rates.create');
        Route::put('tax_rates/{taxRate}', [AdminController\TaxRateController::class, 'update'])->name('tax_rates.update');
        Route::delete('tax_rates/{taxRate}', [AdminController\TaxRateController::class, 'destroy'])->name('tax_rates.delete');

        Route::get('themes', [AdminController\ThemeController::class, 'index'])->name('themes.index');
        Route::put('themes/{code}', [AdminController\ThemeController::class, 'update'])->name('themes.update');

        Route::get('mail_logs', [AdminController\MailLogController::class, 'index'])->name('mail_logs.index');
        Route::get('mail_logs/statistics', [AdminController\MailLogController::class, 'statistics'])->name('mail_logs.statistics');
        Route::get('mail_logs/{mailLog}', [AdminController\MailLogController::class, 'show'])->name('mail_logs.show');
        Route::delete('mail_logs', [AdminController\MailLogController::class, 'destroy'])->name('mail_logs.delete');
        Route::post('mail_logs/batch', [AdminController\MailLogController::class, 'batchAction'])->name('mail_logs.batch');
        Route::post('mail_logs/cleanup', [AdminController\MailLogController::class, 'cleanup'])->name('mail_logs.cleanup');
        Route::post('mail_logs/{mailLog}/resend', [AdminController\MailLogController::class, 'resend'])->name('mail_logs.resend');

        Route::get('mcp_api_keys', [AdminController\McpApiKeyController::class, 'index'])->name('mcp_api_keys.index');
        Route::get('mcp_api_keys/tools', [AdminController\McpApiKeyController::class, 'tools'])->name('mcp_api_keys.tools');
        Route::get('mcp_api_keys/{mcpApiKey}', [AdminController\McpApiKeyController::class, 'show'])->name('mcp_api_keys.show');
        Route::post('mcp_api_keys', [AdminController\McpApiKeyController::class, 'store'])->name('mcp_api_keys.create');
        Route::put('mcp_api_keys/{mcpApiKey}', [AdminController\McpApiKeyController::class, 'update'])->name('mcp_api_keys.update');
        Route::delete('mcp_api_keys/{mcpApiKey}', [AdminController\McpApiKeyController::class, 'destroy'])->name('mcp_api_keys.delete');
        Route::post('mcp_api_keys/{mcpApiKey}/deactivate', [AdminController\McpApiKeyController::class, 'deactivate'])->name('mcp_api_keys.deactivate');

        Route::get('zones', [AdminController\ZoneController::class, 'index'])->name('zones.index');
        Route::get('zones/{zone}', [AdminController\ZoneController::class, 'show'])->name('zones.show');
        Route::post('zones', [AdminController\ZoneController::class, 'store'])->name('zones.create');
        Route::put('zones/{zone}', [AdminController\ZoneController::class, 'update'])->name('zones.update');
        Route::delete('zones/{zone}', [AdminController\ZoneController::class, 'destroy'])->name('zones.delete');
    });
