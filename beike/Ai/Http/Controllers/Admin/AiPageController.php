<?php

namespace Beike\Ai\Http\Controllers\Admin;

use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\AiWidgetNotificationService;
use Beike\Ai\Services\AiProviderConfigService;
use Beike\Ai\Support\AiPermissionChecker;
use Beike\Ai\Support\AiUiConfig;
use Beike\Repositories\ProductRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AiPageController extends AbstractAiAdminController
{
    public function __construct(
        private AiExtensionService $ai,
        private AiUiConfig $uiConfig,
        private AiPermissionChecker $permissionChecker,
        private AiWidgetNotificationService $notificationService,
        private AiProviderConfigService $providerConfigService,
    ) {}

    public function index(): RedirectResponse
    {
        $this->logLegacyRouteUsage(request());

        return redirect()->route(admin_name() . '.home.index');
    }

    public function getScenes(): JsonResponse
    {
        $user      = current_user();
        $sceneKeys = collect($this->ai->scenes())
            ->filter(fn (string $sceneKey) => $this->permissionChecker->canAccessAgent($user, $sceneKey))
            ->values();

        $formattedScenes = $sceneKeys->map(function ($sceneKey) {
            $agent = $this->ai->agent($sceneKey);

            return [
                'handle'      => $sceneKey,
                'name'        => $sceneKey,
                'description' => method_exists($agent, 'description') ? $agent->description() : '',
            ];
        })->values()->toArray();

        return response()->json([
            'success' => true,
            'data'    => $formattedScenes,
        ]);
    }

    public function getSceneConfig(): JsonResponse
    {
        $this->logLegacyRouteUsage(request());

        return response()->json([
            'success' => true,
            'data'    => $this->uiConfig->getSceneConfig(),
        ]);
    }

    public function renderProductCard(Request $request): JsonResponse
    {
        $this->logLegacyRouteUsage($request);

        $productId = (int) ($request->input('product_id', $request->input('id', 0)));
        if ($productId <= 0) {
            return $this->jsonError('INVALID_PRODUCT_ID', '请提供有效的商品 ID', 422);
        }

        try {
            $product = ProductRepo::getProductDetail($productId);
        } catch (\Throwable $e) {
            return $this->jsonError('NOT_FOUND', '商品不存在', 404);
        }

        $productData = $this->formatProductForCard($product);
        $html        = view('ai::admin.ai-chat.components.product-card', [
            'product' => $productData,
        ])->render();

        return response()->json([
            'success' => true,
            'html'    => $html,
            'data'    => $productData,
        ]);
    }

    public function notifications(): JsonResponse
    {
        $this->logLegacyRouteUsage(request());

        return response()->json(
            $this->notificationService->buildForUser(current_user())
        );
    }

    public function bootstrap(): JsonResponse
    {
        $this->logLegacyRouteUsage(request());

        return response()->json([
            'success' => true,
            'data' => [
                'scene_config' => $this->uiConfig->getSceneConfig(),
                'notifications' => $this->notificationService->buildForUser(current_user()),
                'providers' => $this->providerConfigService->getProviders(),
            ],
        ]);
    }
}
