<?php

namespace Beike\Ai\Services\Prompt;

/**
 * 提示词模板
 */
class PromptTemplate
{
    public string $id;

    public string $version;

    public string $system;

    public array $examples;

    public array $variables;

    public array $metadata;

    public function __construct(
        string $id,
        string $version,
        string $system,
        array $examples = [],
        array $variables = [],
        array $metadata = []
    ) {
        $this->id        = $id;
        $this->version   = $version;
        $this->system    = $system;
        $this->examples  = $examples;
        $this->variables = $variables;
        $this->metadata  = $metadata;
    }

    /**
     * 渲染模板
     */
    public function render(array $vars = []): string
    {
        $content = $this->system;

        // 合并变量
        $allVars = array_merge($this->variables, $vars);

        // 处理 {% if var == 'value' %}...{% endif %} 条件渲染
        $content = $this->renderConditionals($content, $allVars);

        // 替换变量
        foreach ($allVars as $key => $value) {
            $content = str_replace("{{\${$key}}}", $value, $content);
            $content = str_replace("{{$key}}", $value, $content);
        }

        // 添加示例
        if (! empty($this->examples)) {
            $content .= "\n\n示例:\n";
            $content .= $this->renderExamples($this->examples);
        }

        return $content;
    }

    /**
     * 渲染条件语句
     */
    protected function renderConditionals(string $content, array $vars): string
    {
        $pattern = '/\{%\s*if\s+(\$?\w+)\s*==\s*[\'"]([^\'"]*)[\'"]\s*%\}(.*?)\{%\s*endif\s*%\}/s';

        return preg_replace_callback($pattern, function ($matches) use ($vars) {
            $varName       = ltrim($matches[1], '$');
            $expectedValue = $matches[2];
            $blockContent  = $matches[3];

            $actualValue = $vars[$varName] ?? '';

            if ((string) $actualValue === $expectedValue) {
                return trim($blockContent);
            }

            return '';
        }, $content);
    }

    /**
     * 渲染示例
     */
    protected function renderExamples(array $examples): string
    {
        $output = '';

        foreach ($examples as $index => $example) {
            // 结构化 few-shot: 数组包含 'role' 和 'content'
            if (is_array($example) && isset($example['role']) && isset($example['content'])) {
                $output .= "[{$example['role']}]: {$example['content']}\n";
            } else {
                // 传统 numbered list
                $output .= ($index + 1) . ". {$example}\n";
            }
        }

        return $output;
    }

    /**
     * 从 YAML 文件创建
     */
    public static function fromYaml(string $path): self
    {
        if (! file_exists($path)) {
            throw new \RuntimeException("Prompt file not found: {$path}");
        }

        $content = file_get_contents($path);
        $data    = yaml_parse($content);

        if ($data === false) {
            throw new \RuntimeException("Failed to parse YAML file: {$path}");
        }

        return new self(
            $data['id']        ?? basename($path, '.yaml'),
            $data['version']   ?? '1.0',
            $data['system']    ?? '',
            $data['examples']  ?? [],
            $data['variables'] ?? [],
            $data['metadata']  ?? []
        );
    }

    /**
     * 从数组创建
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['id']        ?? '',
            $data['version']   ?? '1.0',
            $data['system']    ?? '',
            $data['examples']  ?? [],
            $data['variables'] ?? [],
            $data['metadata']  ?? []
        );
    }

    /**
     * 转换为数组
     */
    public function toArray(): array
    {
        return [
            'id'        => $this->id,
            'version'   => $this->version,
            'system'    => $this->system,
            'examples'  => $this->examples,
            'variables' => $this->variables,
            'metadata'  => $this->metadata,
        ];
    }
}
