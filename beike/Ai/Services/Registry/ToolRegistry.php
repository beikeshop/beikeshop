<?php

namespace Beike\Ai\Services\Registry;

use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\Tool\Tools\BaseTool;

/**
 * AI 工具注册中心
 *
 * @deprecated 委托给 AiExtensionService。此类仅为向后兼容保留。
 */
class ToolRegistry
{
    /**
     * 工具分类
     */
    protected static array $categories = [
        'product'     => '商品管理',
        'order'       => '订单管理',
        'customer'    => '客户管理',
        'report'      => '数据报表',
        'system'      => '系统管理',
        'integration' => '第三方集成',
    ];

    /**
     * 注册工具
     */
    public static function register(string $name, string $class, ?string $category = null): void
    {
        if (! is_subclass_of($class, BaseTool::class)) {
            throw new \InvalidArgumentException('Tool class must extend BaseTool');
        }

        app(AiExtensionService::class)->registerTool($name, $class, $category ?? 'uncategorized');

        hook_action('ai.tool.registered', [
            'name'     => $name,
            'class'    => $class,
            'category' => $category,
        ]);
    }

    /**
     * 获取工具实例
     */
    public static function make(string $name): BaseTool
    {
        $tool = app(AiExtensionService::class)->tool($name);

        if (! $tool instanceof BaseTool) {
            throw new \InvalidArgumentException("Tool [{$name}] is not a BaseTool instance");
        }

        return $tool;
    }

    /**
     * 获取所有工具
     */
    public static function all(): array
    {
        $service = app(AiExtensionService::class);
        $tools   = [];

        foreach ($service->getToolRegistrations() as $name => $class) {
            $tools[$name] = [
                'name'     => $name,
                'class'    => $class,
                'category' => static::extractCategory($name),
                'instance' => null,
            ];
        }

        return $tools;
    }

    /**
     * 按分类获取工具
     */
    public static function byCategory(string $category): array
    {
        return array_filter(
            static::all(),
            fn ($tool) => $tool['category'] === $category
        );
    }

    /**
     * 搜索工具
     */
    public static function search(string $keyword): array
    {
        return array_filter(
            static::all(),
            fn ($tool) => str_contains($tool['name'], $keyword) ||
                        str_contains($tool['class'], $keyword)
        );
    }

    /**
     * 获取工具分类列表
     */
    public static function categories(): array
    {
        return hook_filter('ai.tool.categories', static::$categories);
    }

    /**
     * 检查工具是否存在
     */
    public static function has(string $name): bool
    {
        return app(AiExtensionService::class)->hasTool($name);
    }

    /**
     * 获取工具信息（不包含实例）
     */
    public static function info(string $name): ?array
    {
        $registrations = app(AiExtensionService::class)->getToolRegistrations();

        if (! isset($registrations[$name])) {
            return null;
        }

        return [
            'name'     => $name,
            'class'    => $registrations[$name],
            'category' => static::extractCategory($name),
        ];
    }

    /**
     * 从工具名中提取分类
     */
    protected static function extractCategory(string $name): string
    {
        $parts = explode('.', $name);

        return $parts[0] ?? 'uncategorized';
    }
}
