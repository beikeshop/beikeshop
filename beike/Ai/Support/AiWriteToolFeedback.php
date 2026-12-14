<?php

namespace Beike\Ai\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * 写操作工具执行成功后的统一反馈推断。
 *
 * 约定：工具名以 create / update / delete 结尾，且成功响应含 data.id，
 * 即可自动生成带后台编辑链接的反馈，插件无需额外配置。
 */
class AiWriteToolFeedback
{
    private const LINK_CLASS = 'ai-product-edit-link';

    /** @var array<string, string> */
    private const RESOURCE_LABELS = [
        'product'   => '商品',
        'products'  => '商品',
        'customer'  => '客户',
        'customers' => '客户',
        'article'   => '文章',
        'articles'  => '文章',
        'page'      => '文章',
        'pages'     => '文章',
    ];

    /**
     * @var array<string, list<string>>
     */
    private const ROUTE_SYNONYMS = [
        'article'  => ['pages'],
        'articles' => ['pages'],
        'page'     => ['pages'],
        'pages'    => ['pages'],
    ];

    /**
     * @return array{summary: string, html: string, source: string}|null
     */
    public static function build(array $pending, array $decoded): ?array
    {
        if (! ($decoded['success'] ?? false)) {
            return null;
        }

        $toolName = (string) ($pending['tool_name'] ?? '');
        $parsed   = self::parseWriteOperation($toolName);
        if ($parsed === null) {
            return null;
        }

        $entityId = self::resolveEntityId($decoded, $pending, $parsed['resource']);
        if ($entityId <= 0) {
            return null;
        }

        $label       = self::resourceLabel($parsed['resource']);
        $displayName = self::resolveDisplayName($decoded, $pending);
        $isBypass    = ($pending['arguments']['__confirmation_bypass'] ?? false) === true;
        $editUrl     = self::resolveEditUrl($toolName, $entityId, $parsed['resource']);
        $idLabel     = '#' . $entityId;

        $summary = self::buildSummary(
            $parsed['operation'],
            $label,
            $idLabel,
            $displayName,
            $isBypass
        );

        $html = self::buildHtml(
            $parsed['operation'],
            $label,
            $entityId,
            $displayName,
            $isBypass,
            $editUrl
        );

        return [
            'summary' => $summary,
            'html'    => $html,
            'source'  => 'write_tool_feedback',
        ];
    }

    public static function summary(array $pending, array $decoded): ?string
    {
        $feedback = self::build($pending, $decoded);

        return $feedback['summary'] ?? null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function parseWriteOperation(string $toolName): ?array
    {
        $toolName = trim($toolName);
        if ($toolName === '') {
            return null;
        }

        foreach (['create', 'update', 'delete'] as $operation) {
            if (str_ends_with($toolName, '.' . $operation)) {
                $resource = substr($toolName, 0, -(strlen($operation) + 1));

                return self::normalizedParseResult($resource, $operation);
            }

            if (str_ends_with($toolName, '_' . $operation)) {
                $resource = substr($toolName, 0, -(strlen($operation) + 1));

                return self::normalizedParseResult($resource, $operation);
            }
        }

        return null;
    }

    /**
     * @return array{resource: string, operation: string}|null
     */
    private static function normalizedParseResult(string $resource, string $operation): ?array
    {
        $resource = trim($resource, '._');
        if ($resource === '' || str_contains($resource, '_')) {
            return null;
        }

        return [
            'resource'  => strtolower($resource),
            'operation' => $operation,
        ];
    }

    private static function resolveEntityId(array $decoded, array $pending, string $resource): int
    {
        $data = is_array($decoded['data'] ?? null) ? $decoded['data'] : [];
        $id   = (int) ($data['id'] ?? 0);
        if ($id > 0) {
            return $id;
        }

        $arguments  = is_array($pending['arguments'] ?? null) ? $pending['arguments'] : [];
        $candidates = [
            $resource . '_id',
            Str::singular($resource) . '_id',
            'id',
        ];

        foreach ($candidates as $key) {
            if (! array_key_exists($key, $arguments)) {
                continue;
            }

            $candidate = (int) $arguments[$key];
            if ($candidate > 0) {
                return $candidate;
            }
        }

        return 0;
    }

    private static function resolveDisplayName(array $decoded, array $pending): string
    {
        $data      = is_array($decoded['data'] ?? null) ? $decoded['data'] : [];
        $arguments = is_array($pending['arguments'] ?? null) ? $pending['arguments'] : [];

        foreach (['title', 'name'] as $key) {
            $value = trim((string) ($data[$key] ?? $arguments[$key] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '未命名';
    }

    public static function resolveEditUrl(string $toolName, int $id, ?string $resource = null): ?string
    {
        if ($id <= 0 || ! self::routesAvailable()) {
            return null;
        }

        $resource ??= (string) (self::parseWriteOperation($toolName)['resource'] ?? '');
        if ($resource === '') {
            return null;
        }

        foreach (self::routeCandidates($resource) as $routeName) {
            $qualifiedRouteName = self::qualifiedAdminRouteName($routeName);
            if (! Route::has($qualifiedRouteName)) {
                continue;
            }

            $parameter = self::firstRouteParameterName($qualifiedRouteName);
            if ($parameter === null) {
                continue;
            }

            try {
                return admin_route($routeName, [$parameter => $id]);
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private static function routeCandidates(string $resource): array
    {
        $bases = array_values(array_unique(array_filter([
            $resource,
            Str::singular($resource),
            Str::plural($resource),
            ...(self::ROUTE_SYNONYMS[$resource] ?? []),
            ...(self::ROUTE_SYNONYMS[Str::singular($resource)] ?? []),
            ...(self::ROUTE_SYNONYMS[Str::plural($resource)] ?? []),
        ])));

        $routes = [];
        foreach ($bases as $base) {
            $routes[] = Str::plural(Str::singular($base)) . '.edit';
            $routes[] = Str::singular($base) . '.edit';
        }

        return array_values(array_unique($routes));
    }

    private static function qualifiedAdminRouteName(string $routeName): string
    {
        if (! function_exists('admin_name')) {
            return $routeName;
        }

        $prefix = admin_name() . '.';
        if (str_starts_with($routeName, $prefix)) {
            return $routeName;
        }

        return $prefix . $routeName;
    }

    private static function firstRouteParameterName(string $routeName): ?string
    {
        try {
            $route = Route::getRoutes()->getByName($routeName);
            if ($route === null) {
                return null;
            }

            if (preg_match('/\{([^}]+)\}/', (string) $route->uri(), $matches) !== 1) {
                return 'id';
            }

            return $matches[1] !== '' ? $matches[1] : 'id';
        } catch (\Throwable) {
            return null;
        }
    }

    private static function resourceLabel(string $resource): string
    {
        $resource = strtolower($resource);

        if (isset(self::RESOURCE_LABELS[$resource])) {
            return self::RESOURCE_LABELS[$resource];
        }

        return str_replace('_', ' ', $resource);
    }

    private static function buildSummary(
        string $operation,
        string $label,
        string $idLabel,
        string $displayName,
        bool $isBypass
    ): string {
        return match ($operation) {
            'create' => $isBypass
                ? "{$label} {$idLabel}「{$displayName}」创建成功。"
                : "已确认创建{$label} {$idLabel}「{$displayName}」。",
            'update' => "已确认更新{$label} {$idLabel}。",
            'delete' => "已确认删除{$label} {$idLabel}。",
            default  => '',
        };
    }

    private static function buildHtml(
        string $operation,
        string $label,
        int $entityId,
        string $displayName,
        bool $isBypass,
        ?string $editUrl
    ): string {
        $safeName = e($displayName);
        $idLink   = self::buildIdLink($entityId, $editUrl);

        return match ($operation) {
            'create' => $isBypass
                ? "{$label} {$idLink}「{$safeName}」创建成功。"
                : "已确认创建{$label} {$idLink}「{$safeName}」。",
            'update' => "已确认更新{$label} {$idLink}。",
            'delete' => "已确认删除{$label} {$idLink}。",
            default  => '',
        };
    }

    private static function buildIdLink(int $entityId, ?string $editUrl): string
    {
        if ($editUrl === null || $editUrl === '') {
            return '#' . $entityId;
        }

        $safeUrl = e($editUrl);

        return '<a href="' . $safeUrl . '" class="' . self::LINK_CLASS . '" target="_blank" rel="noopener noreferrer">#'
            . $entityId . '</a>';
    }

    private static function routesAvailable(): bool
    {
        if (! function_exists('admin_route') || ! function_exists('admin_name')) {
            return false;
        }

        try {
            return Route::getFacadeRoot() !== null;
        } catch (\Throwable) {
            return false;
        }
    }
}
