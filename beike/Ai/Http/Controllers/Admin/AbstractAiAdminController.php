<?php

namespace Beike\Ai\Http\Controllers\Admin;

use Beike\Admin\Http\Controllers\Controller;
use Beike\Ai\Support\ProductCardPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

abstract class AbstractAiAdminController extends Controller
{
    protected function jsonError(string $errorCode, string $message, int $status = 500): JsonResponse
    {
        return response()->json([
            'success'    => false,
            'error_code' => $errorCode,
            'message'    => $message,
        ], $status);
    }

    protected function logLegacyRouteUsage(Request $request): void
    {
        $routeName = (string) $request->route()?->getName();

        if ($routeName === '') {
            return;
        }

        $routePrefix          = admin_name() . '.';
        $isLegacyAiChatRoute  = str_starts_with($routeName, $routePrefix . 'ai_chat.');
        $isLegacyAiAgentRoute = str_starts_with($routeName, $routePrefix . 'ai_agent.');

        if (! $isLegacyAiChatRoute && ! $isLegacyAiAgentRoute) {
            return;
        }

        Log::notice('AI legacy route accessed', [
            'route_name'       => $routeName,
            'path'             => $request->path(),
            'method'           => $request->method(),
            'admin_user_id'    => current_user()?->id,
            'deprecated_since' => '2026-04-23',
        ]);
    }

    protected function inferSceneFromAgent(string $agentClass): string
    {
        if ($agentClass === '') {
            return 'chat';
        }

        $sceneMap = [
            'AdminAssistant'       => 'admin',
            'SupervisorAgent'      => 'admin',
            'OrderAnalysisAgent'   => 'order-analysis',
            'CustomerInsightAgent' => 'customer-insight',
            'ProductCatalogAgent'  => 'product-catalog',
            'CustomerServiceAgent' => 'customer-service',
        ];

        $basename = class_basename($agentClass);

        if (isset($sceneMap[$basename])) {
            return $sceneMap[$basename];
        }

        // 直连工具路由落库时 agent 字段存的是 scene slug，而非 Agent 类名
        $knownScenes = array_values($sceneMap);
        if (in_array($agentClass, $knownScenes, true)) {
            return $agentClass;
        }

        if (in_array($basename, $knownScenes, true)) {
            return $basename;
        }

        return 'chat';
    }

    protected function formatProductForCard(mixed $product): array
    {
        return ProductCardPresenter::format($product);
    }

    protected function formatTimeAgo(mixed $datetime): string
    {
        $time = strtotime((string) $datetime);
        $now  = time();
        $diff = $now - $time;

        if ($diff < 60) {
            return '刚刚';
        }

        if ($diff < 3600) {
            return floor($diff / 60) . '分钟前';
        }

        if ($diff < 86400) {
            return floor($diff / 3600) . '小时前';
        }

        if ($diff < 604800) {
            return floor($diff / 86400) . '天前';
        }

        if ($diff < 2592000) {
            return floor($diff / 604800) . '周前';
        }

        return date('Y-m-d', $time);
    }
}
