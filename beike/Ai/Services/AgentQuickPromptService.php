<?php

namespace Beike\Ai\Services;

use Beike\Ai\Services\Agent\Agents\BaseAgent;
use Beike\Ai\Support\AiUiConfig;
use Illuminate\Contracts\Container\Container;

class AgentQuickPromptService
{
    /**
     * @var array<string, array<string, mixed>>|null
     */
    protected ?array $sceneDefinitions = null;

    public function __construct(
        protected Container $container,
        protected ?AiExtensionService $ai = null
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forScene(string $scene): array
    {
        $defaults = $this->normalizeDefaults($scene, $this->defaultPromptsForScene($scene));
        $filtered = hook_filter("ai.agent.{$scene}.quick_prompts", $defaults);

        return $this->mergePrompts($scene, $defaults, is_array($filtered) ? $filtered : []);
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function all(): array
    {
        $scenes = ['chat'];

        foreach ($this->ai()->scenes() as $scene) {
            $scenes[] = $this->agentSceneToUiScene($scene);
        }

        $scenes = array_values(array_unique($scenes));
        $result = [];

        foreach ($scenes as $scene) {
            $result[$scene] = $this->forScene($scene);
        }

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function defaultPromptsForScene(string $scene): array
    {
        $agentScene = $this->uiSceneToAgentScene($scene);

        if (! $this->ai()->hasAgent($agentScene)) {
            return [];
        }

        $agent = $this->ai()->agent($agentScene);

        if (! $agent instanceof BaseAgent) {
            return [];
        }

        return $agent->quickPrompts();
    }

    protected function uiSceneToAgentScene(string $scene): string
    {
        $sceneDefinition = $this->sceneDefinitions()[$scene] ?? null;

        if (is_array($sceneDefinition)) {
            $agentScene = $sceneDefinition['agentScene'] ?? null;

            if (is_string($agentScene) && trim($agentScene) !== '') {
                return trim($agentScene);
            }
        }

        return $scene;
    }

    protected function agentSceneToUiScene(string $scene): string
    {
        $matches = [];

        foreach ($this->sceneDefinitions() as $sceneKey => $sceneDefinition) {
            $agentScene = $sceneDefinition['agentScene'] ?? null;

            if (! is_string($agentScene) || trim($agentScene) === '') {
                continue;
            }

            if (trim($agentScene) === $scene) {
                $matches[] = $sceneKey;
            }
        }

        if ($matches === []) {
            return $scene;
        }

        if (in_array('chat', $matches, true)) {
            return 'chat';
        }

        foreach ($matches as $sceneKey) {
            if ($sceneKey !== 'dashboard') {
                return $sceneKey;
            }
        }

        return $matches[0];
    }

    protected function ai(): AiExtensionService
    {
        return $this->ai ??= $this->container->make(AiExtensionService::class);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function sceneDefinitions(): array
    {
        return $this->sceneDefinitions ??= AiUiConfig::resolveSceneDefinitions();
    }

    /**
     * @param array<int, array<string, mixed>> $prompts
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeDefaults(string $scene, array $prompts): array
    {
        $normalized = [];

        foreach ($prompts as $prompt) {
            if (! is_array($prompt)) {
                continue;
            }

            $key = trim((string) ($prompt['key'] ?? ''));

            if ($key === '') {
                continue;
            }

            $normalized[$key] = array_merge([
                'key'     => $key,
                'text'    => '',
                'scene'   => $scene,
                'tool'    => '',
                'sort'    => 100,
                'enabled' => true,
                'source'  => 'core',
            ], $prompt);
        }

        return array_values($normalized);
    }

    /**
     * @param array<int, array<string, mixed>> $defaults
     * @param array<int, array<string, mixed>> $prompts
     * @return array<int, array<string, mixed>>
     */
    protected function mergePrompts(string $scene, array $defaults, array $prompts): array
    {
        $defaultKeys = [];
        foreach ($defaults as $defaultPrompt) {
            $defaultKeys[(string) $defaultPrompt['key']] = true;
        }

        $merged          = [];
        $seenDefaultKeys = [];

        foreach ($prompts as $prompt) {
            if (! is_array($prompt)) {
                continue;
            }

            $key = trim((string) ($prompt['key'] ?? ''));
            if ($key === '') {
                continue;
            }

            $isFirstDefaultOccurrence = isset($defaultKeys[$key]) && ! isset($seenDefaultKeys[$key]);

            $existing = $merged[$key] ?? [
                'key'     => $key,
                'text'    => '',
                'scene'   => $scene,
                'tool'    => '',
                'sort'    => 100,
                'enabled' => true,
                'source'  => $isFirstDefaultOccurrence ? 'core' : 'plugin',
            ];

            $current            = array_merge($existing, $prompt);
            $current['key']     = $key;
            $current['scene']   = $scene;
            $current['text']    = trim((string) ($current['text'] ?? ''));
            $current['tool']    = trim((string) ($current['tool'] ?? ''));
            $current['sort']    = (int) ($current['sort'] ?? 100);
            $current['enabled'] = (bool) ($current['enabled'] ?? true);

            if (! isset($prompt['source'])) {
                $current['source'] = $isFirstDefaultOccurrence ? 'core' : 'plugin';
            } else {
                $current['source'] = trim((string) $prompt['source']);
            }

            $merged[$key]          = $current;
            $seenDefaultKeys[$key] = true;
        }

        $filtered = array_filter($merged, static function (array $prompt): bool {
            return $prompt['enabled'] === true && $prompt['text'] !== '';
        });

        uasort($filtered, static function (array $left, array $right): int {
            if ($left['sort'] === $right['sort']) {
                return strcmp($left['key'], $right['key']);
            }

            return $left['sort'] <=> $right['sort'];
        });

        return $this->localizePromptTexts($scene, array_values($filtered));
    }

    /**
     * @param array<int, array<string, mixed>> $prompts
     * @return array<int, array<string, mixed>>
     */
    protected function localizePromptTexts(string $scene, array $prompts): array
    {
        foreach ($prompts as $index => $prompt) {
            $key = trim((string) ($prompt['key'] ?? ''));

            if ($key === '') {
                continue;
            }

            $translationKey   = "admin.ai.ui.quick_prompts.{$scene}.{$key}";
            $translated       = trans($translationKey);

            if (is_string($translated) && $translated !== '' && $translated !== $translationKey) {
                $prompts[$index]['text'] = $translated;
            }
        }

        return $prompts;
    }
}
