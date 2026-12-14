<?php

declare(strict_types=1);

namespace Beike\Ai\Services;

use Illuminate\Support\Facades\Http;

class OllamaModelResolver
{
    /**
     * @var array<int, string>|null
     */
    private ?array $installedModels = null;

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public function normalizeSettings(array $settings): array
    {
        if (($settings['aiProvider'] ?? null) !== 'ollama') {
            return $settings;
        }

        $resolvedModel = $this->resolveModel(isset($settings['aiModel']) ? (string) $settings['aiModel'] : null);

        if ($resolvedModel !== null) {
            $settings['aiModel'] = $resolvedModel;
        }

        return $settings;
    }

    /**
     * @param array<string, string> $configuredModels
     * @return array<string, string>
     */
    public function filterProviderModels(array $configuredModels): array
    {
        $installedModels = $this->getInstalledModels();

        if ($installedModels === []) {
            return $configuredModels;
        }

        $filteredModels = [];

        foreach ($configuredModels as $model => $label) {
            if (in_array($model, $installedModels, true)) {
                $filteredModels[$model] = $label;
            }
        }

        if ($filteredModels !== []) {
            return $filteredModels;
        }

        $fallbackModel = $this->resolveModel(null);

        if ($fallbackModel === null) {
            return $configuredModels;
        }

        return [$fallbackModel => $configuredModels[$fallbackModel] ?? $fallbackModel];
    }

    public function resolveModel(?string $requestedModel): ?string
    {
        $requestedModel  = trim((string) $requestedModel);
        $installedModels = $this->getInstalledModels();

        if ($installedModels === []) {
            return $requestedModel !== '' ? $requestedModel : $this->firstConfiguredModel();
        }

        if ($requestedModel !== '' && in_array($requestedModel, $installedModels, true)) {
            return $requestedModel;
        }

        foreach ($this->configuredModels() as $configuredModel) {
            if (in_array($configuredModel, $installedModels, true)) {
                return $configuredModel;
            }
        }

        return $installedModels[0] ?? ($requestedModel !== '' ? $requestedModel : null);
    }

    /**
     * @return array<int, string>
     */
    private function configuredModels(): array
    {
        return array_keys((array) config('ai.beike_providers.ollama.models', []));
    }

    private function firstConfiguredModel(): ?string
    {
        return $this->configuredModels()[0] ?? null;
    }

    /**
     * @return array<int, string>
     */
    private function getInstalledModels(): array
    {
        if ($this->installedModels !== null) {
            return $this->installedModels;
        }

        $url = rtrim((string) config('ai.providers.ollama.url', 'http://localhost:11434'), '/') . '/api/tags';

        try {
            $response = Http::acceptJson()->timeout(2)->get($url);

            if (! $response->successful()) {
                return $this->installedModels = [];
            }

            $models = [];

            foreach ((array) $response->json('models', []) as $model) {
                $name = trim((string) ($model['name'] ?? ''));

                if ($name !== '') {
                    $models[] = $name;
                }
            }

            return $this->installedModels = array_values(array_unique($models));
        } catch (\Throwable) {
            return $this->installedModels = [];
        }
    }
}
