<?php

namespace Beike\Ai\Services\Prompt;

use Illuminate\Support\Facades\Cache;

/**
 * 提示词管理器
 * 支持版本控制、缓存、A/B 测试
 */
class PromptManager
{
    /**
     * 提示词目录
     */
    protected string $promptsPath;

    /**
     * 缓存 TTL
     */
    protected int $cacheTtl = 3600;

    /**
     * 已加载的模板
     */
    protected array $loadedTemplates = [];

    /**
     * A/B 测试实例
     */
    protected ?PromptABTest $abTest = null;

    public function __construct(?string $promptsPath = null)
    {
        $this->promptsPath = $promptsPath ?? resource_path('prompts');
    }

    /**
     * 设置 A/B 测试实例
     */
    public function setAbTest(PromptABTest $abTest): self
    {
        $this->abTest = $abTest;

        return $this;
    }

    /**
     * 获取 A/B 测试实例
     */
    public function getAbTest(): ?PromptABTest
    {
        return $this->abTest;
    }

    /**
     * 加载提示词模板
     */
    public function load(string $promptId, string $version = 'latest'): PromptTemplate
    {
        $cacheKey = "prompt.{$promptId}.{$version}";

        // 尝试从缓存获取
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return PromptTemplate::fromArray($cached);
        }

        // 尝试从已加载的模板获取
        $templateKey = "{$promptId}:{$version}";
        if (isset($this->loadedTemplates[$templateKey])) {
            return $this->loadedTemplates[$templateKey];
        }

        // 从文件加载
        $template = $this->loadFromFile($promptId, $version);

        // 缓存
        Cache::put($cacheKey, $template->toArray(), $this->cacheTtl);
        $this->loadedTemplates[$templateKey] = $template;

        return $template;
    }

    /**
     * 渲染提示词
     */
    public function render(string $promptId, array $variables = [], string $version = 'latest', ?string $userId = null): string
    {
        // 检查 A/B 测试
        if ($this->abTest !== null && $userId !== null) {
            $abVersion = $this->abTest->assignVariant($promptId, $userId);
            if ($abVersion !== 'latest') {
                $version = $abVersion;
            }
        }

        $template = $this->load($promptId, $version);

        return $template->render($variables);
    }

    /**
     * 注册模板
     */
    public function register(string $promptId, PromptTemplate $template): self
    {
        $templateKey                         = "{$promptId}:{$template->version}";
        $this->loadedTemplates[$templateKey] = $template;

        // 缓存
        $cacheKey = "prompt.{$promptId}.{$template->version}";
        Cache::put($cacheKey, $template->toArray(), $this->cacheTtl);

        return $this;
    }

    /**
     * 从文件加载模板
     */
    protected function loadFromFile(string $promptId, string $version): PromptTemplate
    {
        // 确定文件路径
        if ($version === 'latest') {
            $path = $this->findLatestVersion($promptId);
        } else {
            $path = $this->promptsPath . "/{$promptId}-{$version}.yaml";
        }

        if (! file_exists($path)) {
            throw new \RuntimeException("Prompt not found: {$promptId} (version: {$version})");
        }

        return PromptTemplate::fromYaml($path);
    }

    /**
     * 查找最新版本
     */
    protected function findLatestVersion(string $promptId): string
    {
        $pattern = $this->promptsPath . "/{$promptId}-*.yaml";
        $files   = glob($pattern);

        if (empty($files)) {
            throw new \RuntimeException("No versions found for prompt: {$promptId}");
        }

        // 按修改时间排序，返回最新的
        usort($files, function ($a, $b) {
            return filemtime($b) - filemtime($a);
        });

        return $files[0];
    }

    /**
     * 获取所有版本
     */
    public function getVersions(string $promptId): array
    {
        $pattern = $this->promptsPath . "/{$promptId}-*.yaml";
        $files   = glob($pattern);

        $versions = [];
        foreach ($files as $file) {
            $basename   = basename($file, '.yaml');
            $version    = str_replace("{$promptId}-", '', $basename);
            $versions[] = [
                'version'  => $version,
                'file'     => $file,
                'modified' => filemtime($file),
            ];
        }

        return $versions;
    }

    /**
     * 比较两个版本
     */
    public function compare(string $promptId, string $v1, string $v2): array
    {
        $template1 = $this->load($promptId, $v1);
        $template2 = $this->load($promptId, $v2);

        return [
            'v1' => [
                'version'   => $v1,
                'length'    => strlen($template1->system),
                'variables' => count($template1->variables),
                'examples'  => count($template1->examples),
            ],
            'v2' => [
                'version'   => $v2,
                'length'    => strlen($template2->system),
                'variables' => count($template2->variables),
                'examples'  => count($template2->examples),
            ],
            'diff' => [
                'length_diff'    => strlen($template2->system)      - strlen($template1->system),
                'variables_diff' => count($template2->variables)    - count($template1->variables),
            ],
        ];
    }

    /**
     * 清除缓存
     */
    public function clearCache(?string $promptId = null): self
    {
        if ($promptId !== null) {
            // 清除特定提示词的缓存
            $versions = $this->getVersions($promptId);
            foreach ($versions as $version) {
                Cache::forget("prompt.{$promptId}.{$version['version']}");
            }
            Cache::forget("prompt.{$promptId}.latest");
        }
        // 清除所有提示词缓存
        // 注意：这需要根据缓存驱动实现

        return $this;
    }

    /**
     * 设置缓存 TTL
     */
    public function setCacheTtl(int $ttl): self
    {
        $this->cacheTtl = $ttl;

        return $this;
    }

    /**
     * 获取提示词路径
     */
    public function getPromptsPath(): string
    {
        return $this->promptsPath;
    }

    /**
     * 设置提示词路径
     */
    public function setPromptsPath(string $path): self
    {
        $this->promptsPath = $path;

        return $this;
    }
}
