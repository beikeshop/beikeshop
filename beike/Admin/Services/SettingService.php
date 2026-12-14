<?php

/**
 * SettingService.php
 *
 * @copyright  2023 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2023-12-13 12:12:57
 * @modified   2023-12-13 12:12:57
 */

namespace Beike\Admin\Services;

use Beike\Repositories\CurrencyRepo;
use Beike\Repositories\SettingRepo;
use Exception;

class SettingService
{
    /**
     * 保存前统一整理设置数据。
     *
     * @throws \Exception
     */
    public static function prepareSettingsForStorage(array $settings): array
    {
        $selectedModel = trim((string) ($settings['ai_model'] ?? ''));
        if (str_contains($selectedModel, ',')) {
            throw new Exception('当前仅支持配置一个 AI 模型，请填写单个模型 ID');
        }

        if (($settings['ai_provider'] ?? null) !== 'custom') {
            return $settings;
        }

        $customName    = trim((string) ($settings['ai_custom_name'] ?? ''));
        $apiEndpoint   = self::normalizeOpenAiCompatibleEndpoint((string) ($settings['ai_api_endpoint'] ?? ''));
        $selectedModel = trim((string) ($settings['ai_model'] ?? ''));
        $customModels  = self::normalizeCustomModelList((string) ($settings['ai_custom_models'] ?? ''));

        if ($customModels === '' && $selectedModel !== '') {
            $customModels = $selectedModel;
        }

        if ($selectedModel === '' && $customModels !== '') {
            $selectedModel = explode(',', $customModels)[0];
        }

        if ($customName === '' || $apiEndpoint === '' || $selectedModel === '') {
            throw new Exception('自定义 AI 提供商必须填写名称、API 地址和模型名称');
        }

        $settings['ai_custom_name']   = $customName;
        $settings['ai_api_endpoint']  = $apiEndpoint;
        $settings['ai_model']         = $selectedModel;
        // 保留旧字段以兼容历史数据，但只存当前单个模型。
        $settings['ai_custom_models'] = $selectedModel;

        return $settings;
    }

    /**
     * 保存系统设置
     * @param $settings
     * @return void
     * @throws \Throwable
     */
    public static function storeSettings($settings)
    {
        $settings = self::prepareSettingsForStorage((array) $settings);

        if (isset($settings['currency'])) {
            $currency = CurrencyRepo::findByCode($settings['currency']);
            if ($currency->value != 1) {
                throw new Exception('默认货币汇率必须为1 <a href="' . admin_route('currencies.index') . '">前往设置</a>');
            }
        }

        // 验证 admin_name 字段，仅支持小写字母和数字
        if (isset($settings['admin_name'])) {
            $adminName = $settings['admin_name'];
            if (! preg_match('/^[a-z0-9]+$/', $adminName)) {
                throw new Exception(trans('admin/setting.admin_name_error'));
            }
        }

        foreach ($settings as $key => $value) {
            SettingRepo::storeValue($key, $value);
        }
    }

    protected static function normalizeCustomModelList(string $customModels): string
    {
        $models = array_values(array_unique(array_filter(array_map(
            static fn ($model) => trim($model),
            explode(',', $customModels)
        ))));

        return implode(',', $models);
    }

    protected static function normalizeOpenAiCompatibleEndpoint(string $endpoint): string
    {
        $endpoint = trim($endpoint);
        if ($endpoint === '') {
            return '';
        }

        $parts = parse_url($endpoint);
        if (! is_array($parts)) {
            return $endpoint;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = trim((string) ($parts['path'] ?? ''), '/');

        if ($host === 'coding.dashscope.aliyuncs.com') {
            return 'https://dashscope.aliyuncs.com/compatible-mode/v1';
        }

        if ($host === 'dashscope.aliyuncs.com' && ($path === '' || $path === 'v1')) {
            return 'https://dashscope.aliyuncs.com/compatible-mode/v1';
        }

        return $endpoint;
    }
}
