<?php

namespace Beike\Ai\Support;

use Beike\Plugin\Manager;
use Illuminate\Contracts\Translation\Translator;

class AiLangLoader
{
    public function __construct(
        protected Translator $translator,
        protected ?Manager $pluginManager = null
    ) {
        $this->pluginManager ??= app('plugin');
    }

    /**
     * Merge AI lang extensions from enabled plugins into admin.ai.* for each locale.
     */
    public function registerPluginExtensions(): void
    {
        if (! function_exists('installed') || ! installed()) {
            return;
        }

        foreach ($this->supportedLocales() as $locale) {
            $extensions = $this->collectPluginExtensions($locale);

            if ($extensions === []) {
                continue;
            }

            /** @var array<string, mixed> $extensions */
            $extensions = hook_filter('ai.lang.extensions', $extensions, $locale);

            if (! is_array($extensions) || $extensions === []) {
                continue;
            }

            $this->mergeIntoAdminAiGroup($locale, $extensions);
        }
    }

    /**
     * @param array<string, mixed> $extensions
     */
    protected function mergeIntoAdminAiGroup(string $locale, array $extensions): void
    {
        $this->translator->load('*', 'admin/ai', $locale);

        if (! $this->translator instanceof \Illuminate\Translation\Translator) {
            return;
        }

        $reflection = new \ReflectionClass($this->translator);
        $property   = $reflection->getProperty('loaded');
        $property->setAccessible(true);

        /** @var array<string, mixed> $loaded */
        $loaded = $property->getValue($this->translator);

        $existing = $loaded['*']['admin/ai'][$locale] ?? [];
        if (! is_array($existing)) {
            $existing = [];
        }

        $loaded['*']['admin/ai'][$locale] = array_replace_recursive($existing, $extensions);
        $property->setValue($this->translator, $loaded);
    }

    /**
     * @param array<int, array<string, mixed>> $chunks
     * @return array<string, mixed>
     */
    public static function mergeExtensionChunks(array $chunks): array
    {
        $merged = [];

        foreach ($chunks as $chunk) {
            if (! is_array($chunk) || $chunk === []) {
                continue;
            }

            $merged = array_replace_recursive($merged, $chunk);
        }

        return $merged;
    }

    /**
     * @return array<int, string>
     */
    public function supportedLocales(): array
    {
        $paths = glob(lang_path('*/admin/ai.php')) ?: [];

        $locales = array_values(array_unique(array_filter(array_map(
            static function (string $path): ?string {
                $locale = basename(dirname(dirname($path)));

                return is_string($locale) && $locale !== '' ? $locale : null;
            },
            $paths
        ))));

        sort($locales);

        return $locales;
    }

    /**
     * @return array<string, mixed>
     */
    public function collectPluginExtensions(string $locale): array
    {
        $chunks = [];

        foreach ($this->enabledPluginCodes() as $pluginCode) {
            $chunk = $this->loadPluginExtension($pluginCode, $locale);

            if ($chunk !== []) {
                $chunks[] = $chunk;
            }
        }

        $merged = self::mergeExtensionChunks($chunks);

        return is_array($merged) ? $merged : [];
    }

    /**
     * @return array<int, string>
     */
    protected function enabledPluginCodes(): array
    {
        try {
            $plugins = $this->pluginManager->getEnabledPlugins();
        } catch (\Throwable) {
            return [];
        }

        $codes = [];

        foreach ($plugins as $plugin) {
            $code = trim((string) $plugin->getDirname());

            if ($code !== '') {
                $codes[] = $code;
            }
        }

        sort($codes);

        return $codes;
    }

    /**
     * @return array<string, mixed>
     */
    protected function loadPluginExtension(string $pluginCode, string $locale): array
    {
        $basePath = plugin_path($pluginCode . '/Lang/' . $locale . '/admin');
        $chunks   = [];

        $aiPath = $basePath . '/ai.php';
        if (is_file($aiPath)) {
            $ai = $this->loadPhpArray($aiPath);
            if ($ai !== []) {
                $chunks[] = $ai;
            }
        }

        $uiPath = $basePath . '/ai_ui.php';
        if (is_file($uiPath)) {
            $ui = $this->loadPhpArray($uiPath);
            if ($ui !== []) {
                $chunks[] = ['ui' => $ui];
            }
        }

        return self::mergeExtensionChunks($chunks);
    }

    /**
     * @return array<string, mixed>
     */
    protected function loadPhpArray(string $path): array
    {
        try {
            $data = require $path;
        } catch (\Throwable) {
            return [];
        }

        return is_array($data) ? $data : [];
    }
}
