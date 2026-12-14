<?php

namespace Beike\Ai\Services;

use Beike\Ai\Repositories\AiProviderRepo;
use Beike\Models\AiProvider;
use Beike\Models\Setting;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Collection;

/**
 * AI 提供商配置管理服务
 *
 * 优先从数据库读取提供商配置，回退到 config/ai.php 文件配置。
 */
class AiProviderConfigService
{
    protected const CACHE_KEY = 'ai.providers_config.v2';

    protected const CACHE_TTL = 3600;

    public function __construct(protected Cache $cache) {}

    /**
     * 获取所有可用的提供商（优先数据库，回退文件配置）
     */
    public function getProviders(): array
    {
        $providers = $this->cache->remember(self::CACHE_KEY, self::CACHE_TTL, function (): array {
            $dbProviders = $this->getFromDatabase();
            // 数据库配置优先，同时补齐配置模板中新增的内置 Provider，避免旧安装缺少新 Provider。
            $providers = array_merge($this->getFromFileConfig(), $dbProviders->toArray());
            // Ollama 是本地部署工具，不作为后台内置 Provider 展示；旧安装记录直接隐藏。
            unset($providers['ollama']);

            return $providers;
        });

        // 系统设置在每次读取时覆盖，避免缓存中的旧密钥用于聊天请求。
        $providers = $this->applySystemProviderOverrides($providers);

        $customProvider = $this->buildCustomProviderOption(
            (string) $this->getSystemSetting('ai_custom_name', ''),
            (string) $this->getSystemSetting('ai_model', '')
        );

        $providers['custom'] = [
            'key'        => 'custom',
            'name'       => $customProvider['name'],
            'driver'     => $customProvider['driver'],
            'protocol'   => 'openai_chat_completions',
            'api_key'    => (string) $this->getSystemSetting('ai_api_key', ''),
            'api_url'    => $this->normalizeOpenAiCompatibleEndpoint((string) $this->getSystemSetting('ai_api_endpoint', '')),
            'enabled'    => true,
            'sort_order' => 999999,
            'models'     => $customProvider['models'],
            'extra'      => [],
            'capabilities' => [
                'stream' => true,
                'tools' => true,
                'json_schema' => false,
            ],
        ];

        return $providers;
    }

    /**
     * 获取指定提供商的配置
     */
    public function getProvider(string $key): ?array
    {
        $providers = $this->getProviders();

        return $providers[$key] ?? null;
    }

    /**
     * 获取指定提供商的可用模型
     */
    public function getModels(string $key): array
    {
        $provider = $this->getProvider($key);

        return $provider['models'] ?? [];
    }

    /**
     * 获取指定提供商的默认模型
     */
    public function getDefaultModel(string $key): ?string
    {
        $models = $this->getModels($key);

        return array_key_first($models);
    }

    /**
     * 获取所有启用的提供商 keys（按排序顺序）
     */
    public function getEnabledProviderKeys(): array
    {
        $providers = $this->getProviders();

        return array_filter(array_keys($providers), function ($key) use ($providers) {
            return $providers[$key]['enabled'] ?? true;
        });
    }

    /**
     * 获取第一个启用的提供商 key
     */
    public function getFirstEnabledProviderKey(): ?string
    {
        $enabledKeys = $this->getEnabledProviderKeys();

        return $enabledKeys[0] ?? null;
    }

    /**
     * 获取提供商的 API 调用配置（用于 Laravel AI SDK）
     */
    public function getApiConfig(string $key): array
    {
        if ($key === 'custom') {
            return [
                'driver' => 'openai',
                'key'    => (string) $this->getSystemSetting('ai_api_key', ''),
                'url'    => $this->normalizeOpenAiCompatibleEndpoint((string) $this->getSystemSetting('ai_api_endpoint', '')),
            ];
        }

        $dbProvider = AiProviderRepo::findByKey($key);

        if ($dbProvider !== null) {
            $config        = $dbProvider->toApiConfig();
            $config['url'] = $this->normalizeOpenAiCompatibleEndpoint((string) ($config['url'] ?? ''));
            $config        = $this->applySystemApiOverridesToConfig($key, $config);

            return array_filter($config, static fn ($value) => $value !== '');
        }

        // 回退到文件配置
        $fileConfig = config("ai.beike_providers.{$key}");

        if ($fileConfig !== null) {
            $config = [
                'driver' => $fileConfig['driver'] ?? 'openai',
                'key'    => $fileConfig['key']    ?? '',
                'url'    => $this->normalizeOpenAiCompatibleEndpoint((string) ($fileConfig['url'] ?? '')),
            ];

            return array_filter(
                $this->applySystemApiOverridesToConfig($key, $config),
                static fn ($value) => $value !== ''
            );
        }

        return [];
    }

    public function buildCustomProviderOption(string $name, string $customModels): array
    {
        $name = trim($name);

        return [
            'name'   => $name !== '' ? $name : '自定义',
            'driver' => 'openai',
            'models' => $this->normalizeModelMap($customModels),
        ];
    }

    public function normalizeProviderModel(string $providerKey, ?string $model): ?string
    {
        $model = is_string($model) ? trim($model) : null;
        if ($model === null || $model === '') {
            return $model;
        }

        return $model;
    }

    /**
     * 清除缓存
     */
    public function flushCache(): void
    {
        $this->cache->forget(self::CACHE_KEY);
    }

    /**
     * 从数据库获取提供商配置
     */
    protected function getFromDatabase(): Collection
    {
        $providers = AiProviderRepo::getEnabled()->get();

        if ($providers->isEmpty()) {
            return collect();
        }

        return $providers->mapWithKeys(function (AiProvider $provider) {
            return [
                $provider->key => [
                    'key'        => $provider->key,
                    'name'       => $provider->name,
                    'driver'     => $provider->driver,
                    'protocol'   => $provider->protocol ?: 'openai_chat_completions',
                    'api_key'    => $provider->api_key,
                    'api_url'    => $provider->api_url,
                    'enabled'    => $provider->enabled,
                    'sort_order' => $provider->sort_order,
                    'models'     => $provider->getModels(),
                    'extra'      => $provider->extra,
                ],
            ];
        });
    }

    /**
     * 从文件配置获取提供商（回退逻辑）
     */
    protected function getFromFileConfig(): array
    {
        $configProviders = config('ai.beike_providers', []);
        $result          = [];

        foreach ($configProviders as $key => $config) {
            $result[$key] = [
                'key'        => $key,
                'name'       => $config['name']   ?? $key,
                'driver'     => $config['driver'] ?? 'openai',
                'protocol'   => $config['protocol'] ?? 'openai_chat_completions',
                'api_key'    => $config['key']    ?? '',
                'api_url'    => $this->normalizeOpenAiCompatibleEndpoint((string) ($config['url'] ?? '')),
                'enabled'    => true,
                'sort_order' => 0,
                'models'     => $config['models'] ?? [],
                'extra'      => [],
            ];
        }

        return $result;
    }

    protected function normalizeModelMap(string $customModels): array
    {
        $models = array_values(array_unique(array_filter(array_map(
            static fn ($model) => trim($model),
            explode(',', $customModels)
        ))));

        return collect($models)->mapWithKeys(static fn ($model) => [$model => $model])->all();
    }

    protected function applySystemProviderOverrides(array $providers): array
    {
        $selectedProvider = trim((string) $this->getSystemSetting('ai_provider', ''));
        if ($selectedProvider === '' || ! isset($providers[$selectedProvider])) {
            return $providers;
        }

        $providers[$selectedProvider] = $this->applySystemApiOverridesToProvider(
            $selectedProvider,
            $providers[$selectedProvider]
        );

        return $providers;
    }

    protected function applySystemApiOverridesToProvider(string $providerKey, array $provider): array
    {
        $config = [
            'driver' => $provider['driver']  ?? 'openai',
            'key'    => $provider['api_key'] ?? '',
            'url'    => $provider['api_url'] ?? '',
        ];

        $config = $this->applySystemApiOverridesToConfig($providerKey, $config);

        $provider['api_key'] = $config['key'] ?? '';
        $provider['api_url'] = $config['url'] ?? '';

        return $provider;
    }

    protected function applySystemApiOverridesToConfig(string $providerKey, array $config): array
    {
        $selectedProvider  = trim((string) $this->getSystemSetting('ai_provider', ''));
        $systemApiKey      = trim((string) $this->getSystemSetting('ai_api_key', ''));
        $systemApiEndpoint = $this->normalizeOpenAiCompatibleEndpoint((string) $this->getSystemSetting('ai_api_endpoint', ''));

        return $this->applyExplicitApiOverridesToConfig(
            $providerKey,
            $config,
            $selectedProvider,
            $systemApiKey,
            $systemApiEndpoint
        );
    }

    protected function applyExplicitApiOverridesToConfig(
        string $providerKey,
        array $config,
        string $selectedProvider,
        string $systemApiKey,
        string $systemApiEndpoint
    ): array {
        if ($selectedProvider === '' || $selectedProvider !== $providerKey) {
            return $config;
        }

        if ($systemApiKey !== '') {
            $config['key'] = $systemApiKey;
        }

        if ($systemApiEndpoint !== '') {
            $config['url'] = $systemApiEndpoint;
        }

        return $config;
    }

    protected function getSystemSetting(string $name, mixed $default = null): mixed
    {
        $value = system_setting("base.{$name}", null);

        if ($this->hasMeaningfulSettingValue($value)) {
            return $value;
        }

        $record = Setting::query()
            ->where('type', 'system')
            ->where('space', 'base')
            ->where('name', $name)
            ->first(['value', 'json']);

        if ($record === null) {
            return $default;
        }

        if ((bool) $record->json) {
            return json_decode((string) $record->value, true);
        }

        return $record->value ?? $default;
    }

    protected function hasMeaningfulSettingValue(mixed $value): bool
    {
        if (is_string($value)) {
            return trim($value) !== '';
        }

        return $value !== null;
    }

    protected function normalizeOpenAiCompatibleEndpoint(string $endpoint): string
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
