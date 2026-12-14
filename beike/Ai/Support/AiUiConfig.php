<?php

namespace Beike\Ai\Support;

use Beike\Ai\Services\AgentQuickPromptService;

class AiUiConfig
{
    public function __construct(
        protected ?AgentQuickPromptService $quickPromptService = null
    ) {
        $this->quickPromptService ??= app(AgentQuickPromptService::class);
    }

    /**
     * AI 助手左侧菜单支持以下 Hook 扩展点：
     * - ai.ui.navigation.dashboard
     * - ai.ui.navigation.chat
     * - ai.ui.navigation.features
     * - ai.ui.navigation.history
     * - ai.ui.navigation.settings
     * - ai.ui.scenes
     *
     * 开发者示例说明见 docs/ai-agent-navigation-hooks.md
     */
    public function getSceneConfig(): array
    {
        $scenes         = $this->getScenes();
        $suggestEnabled = system_setting('base.ai_suggest_enabled');

        return [
            'icon'             => system_setting('base.ai_agent_icon', '') ?: asset('image/beikeshop_ai_logo.png'),
            'agentName'        => system_setting('base.ai_agent_name', 'Beike AI'),
            'suggestEnabled'   => $suggestEnabled === null ? true : (bool) $suggestEnabled,
            'messageMaxLength' => max((int) system_setting('base.ai_message_max_length', 500), 1),
            'defaultScene'     => 'dashboard',
            'navigation'       => $this->getNavigation(),
            'scenes'           => $scenes,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getNavigation(): array
    {
        $dashboardItems = hook_filter('ai.ui.navigation.dashboard', [
            [
                'key'         => 'dashboard',
                'title'       => trans('admin.ai.ui.navigation.dashboard.title'),
                'group'       => 'main',
                'groupTitle'  => '',
                'action'      => 'switchView',
                'target'      => 'dashboard',
                'icon'        => 'house',
                'sort'        => 10,
                'description' => trans('admin.ai.ui.navigation.dashboard.description'),
            ],
        ]);

        $chatItems = hook_filter('ai.ui.navigation.chat', [
            [
                'key'         => 'chat',
                'title'       => trans('admin.ai.ui.navigation.chat.title'),
                'group'       => 'main',
                'groupTitle'  => '',
                'action'      => 'newChat',
                'target'      => 'chat',
                'icon'        => 'plus',
                'sort'        => 20,
                'description' => trans('admin.ai.ui.navigation.chat.description'),
            ],
        ]);

        $featureItems = hook_filter('ai.ui.navigation.features', [
            [
                'key'         => 'orders',
                'title'       => trans('admin.ai.ui.navigation.orders.title'),
                'group'       => 'feature',
                'groupTitle'  => trans('admin.ai.ui.navigation.groups.feature'),
                'action'      => 'scene',
                'target'      => 'orders',
                'icon'        => 'cart',
                'sort'        => 30,
                'description' => trans('admin.ai.ui.navigation.orders.description'),
            ],
            [
                'key'         => 'customers',
                'title'       => trans('admin.ai.ui.navigation.customers.title'),
                'group'       => 'feature',
                'groupTitle'  => '',
                'action'      => 'scene',
                'target'      => 'customers',
                'icon'        => 'people',
                'sort'        => 40,
                'description' => trans('admin.ai.ui.navigation.customers.description'),
            ],
            [
                'key'         => 'products',
                'title'       => trans('admin.ai.ui.navigation.products.title'),
                'group'       => 'feature',
                'groupTitle'  => '',
                'action'      => 'scene',
                'target'      => 'products',
                'icon'        => 'box',
                'sort'        => 50,
                'description' => trans('admin.ai.ui.navigation.products.description'),
            ],
        ]);

        $toolsItems = hook_filter('ai.ui.navigation.tools', [
            [
                'key'         => 'tools',
                'title'       => trans('admin.ai.ui.navigation.tools.title'),
                'group'       => 'system',
                'groupTitle'  => '',
                'action'      => 'switchView',
                'target'      => 'tools',
                'icon'        => 'wrench',
                'sort'        => 75,
                'description' => trans('admin.ai.ui.navigation.tools.description'),
            ],
        ]);

        $historyItems = hook_filter('ai.ui.navigation.history', [
            [
                'key'         => 'history',
                'title'       => trans('admin.ai.ui.navigation.history.title'),
                'group'       => 'system',
                'groupTitle'  => trans('admin.ai.ui.navigation.groups.system'),
                'action'      => 'switchView',
                'target'      => 'history',
                'icon'        => 'clock',
                'sort'        => 70,
                'description' => trans('admin.ai.ui.navigation.history.description'),
            ],
        ]);

        $settingsItems = hook_filter('ai.ui.navigation.settings', [
            [
                'key'         => 'settings',
                'title'       => trans('admin.ai.ui.navigation.settings.title'),
                'group'       => 'system',
                'groupTitle'  => '',
                'action'      => 'switchView',
                'target'      => 'settings',
                'icon'        => 'gear',
                'sort'        => 80,
                'description' => trans('admin.ai.ui.navigation.settings.description'),
            ],
        ]);

        $navigation = array_merge(
            $dashboardItems,
            $chatItems,
            $featureItems,
            $historyItems,
            $toolsItems,
            $settingsItems
        );

        usort($navigation, static function (array $left, array $right): int {
            return ($left['sort'] ?? 0) <=> ($right['sort'] ?? 0);
        });

        return $navigation;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function getScenes(): array
    {
        $scenes = self::resolveSceneDefinitions();

        foreach ($this->quickPromptService->all() as $scene => $quickPrompts) {
            if (! isset($scenes[$scene])) {
                continue;
            }

            $scenes[$scene]['quickPrompts'] = array_slice($quickPrompts, 0, 6);
        }

        return $scenes;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function resolveSceneDefinitions(): array
    {
        $scenes = [
            'dashboard' => [
                'title'          => trans('admin.ai.ui.scenes.dashboard.title'),
                'welcomeMessage' => trans('admin.ai.ui.scenes.dashboard.welcome'),
            ],
            'chat' => [
                'title'          => trans('admin.ai.ui.scenes.chat.title'),
                'welcomeMessage' => trans('admin.ai.ui.scenes.chat.welcome'),
            ],
            'orders' => [
                'title'          => trans('admin.ai.ui.scenes.orders.title'),
                'welcomeMessage' => trans('admin.ai.ui.scenes.orders.welcome'),
            ],
            'customers' => [
                'title'          => trans('admin.ai.ui.scenes.customers.title'),
                'welcomeMessage' => trans('admin.ai.ui.scenes.customers.welcome'),
            ],
            'products' => [
                'title'          => trans('admin.ai.ui.scenes.products.title'),
                'welcomeMessage' => trans('admin.ai.ui.scenes.products.welcome'),
            ],
        ];

        $extendedScenes = hook_filter('ai.ui.scenes', $scenes);
        if (is_array($extendedScenes)) {
            $scenes = $extendedScenes;
        }

        foreach ($scenes as $sceneKey => &$scene) {
            $scene      = is_array($scene) ? $scene : [];
            $agentScene = $scene['agentScene'] ?? self::getAgentSceneForUiScene($sceneKey);
            $agentScene = is_string($agentScene) && trim($agentScene) !== ''
                ? trim($agentScene)
                : self::getAgentSceneForUiScene($sceneKey);
            $scene['agentScene'] = $agentScene;
        }
        unset($scene);

        return $scenes;
    }

    private static function getAgentSceneForUiScene(string $sceneKey): string
    {
        return match ($sceneKey) {
            'chat', 'dashboard' => 'admin',
            'orders'    => 'order-analysis',
            'customers' => 'customer-insight',
            'products'  => 'product-catalog',
            default     => $sceneKey,
        };
    }
}
