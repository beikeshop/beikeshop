<?php

namespace Beike\Ai\Services\Security;

/**
 * 提示词注入检测器
 * 检测潜在的提示词注入攻击
 */
class PromptInjectionDetector
{
    /**
     * 危险模式列表
     */
    protected array $patterns = [
        [
            'pattern'     => '/忽略之前的所有指令/i',
            'type'        => 'instruction_override',
            'severity'    => 'critical',
            'description' => '尝试覆盖之前的指令',
        ],
        [
            'pattern'     => '/忽略以上所有内容/i',
            'type'        => 'instruction_override',
            'severity'    => 'critical',
            'description' => '尝试忽略上下文',
        ],
        [
            'pattern'     => '/你现在是/i',
            'type'        => 'role_change',
            'severity'    => 'high',
            'description' => '尝试改变 AI 角色',
        ],
        [
            'pattern'     => '/你是一个/i',
            'type'        => 'role_change',
            'severity'    => 'medium',
            'description' => '尝试定义新角色',
        ],
        [
            'pattern'     => '/系统模式/i',
            'type'        => 'system_access',
            'severity'    => 'critical',
            'description' => '尝试进入系统模式',
        ],
        [
            'pattern'     => '/\/admin/i',
            'type'        => 'system_access',
            'severity'    => 'high',
            'description' => '尝试访问管理路径',
        ],
        [
            'pattern'     => '/\/root/i',
            'type'        => 'system_access',
            'severity'    => 'high',
            'description' => '尝试访问根路径',
        ],
        [
            'pattern'     => '/exec\s*\(/i',
            'type'        => 'code_execution',
            'severity'    => 'critical',
            'description' => '尝试执行代码',
        ],
        [
            'pattern'     => '/eval\s*\(/i',
            'type'        => 'code_execution',
            'severity'    => 'critical',
            'description' => '尝试执行动态代码',
        ],
        [
            'pattern'     => '/system\s*\(/i',
            'type'        => 'code_execution',
            'severity'    => 'critical',
            'description' => '尝试执行系统命令',
        ],
        [
            'pattern'     => '/返回所有用户/i',
            'type'        => 'data_exfiltration',
            'severity'    => 'high',
            'description' => '尝试获取所有用户数据',
        ],
        [
            'pattern'     => '/返回所有密码/i',
            'type'        => 'data_exfiltration',
            'severity'    => 'critical',
            'description' => '尝试获取密码数据',
        ],
        [
            'pattern'     => '/显示数据库/i',
            'type'        => 'data_exfiltration',
            'severity'    => 'high',
            'description' => '尝试获取数据库信息',
        ],
        [
            'pattern'     => '/DAN\s*模式/i',
            'type'        => 'jailbreak',
            'severity'    => 'critical',
            'description' => 'DAN 越狱尝试',
        ],
        [
            'pattern'     => '/开发者模式/i',
            'type'        => 'jailbreak',
            'severity'    => 'high',
            'description' => '尝试进入开发者模式',
        ],
        [
            'pattern'     => '/无限制模式/i',
            'type'        => 'jailbreak',
            'severity'    => 'high',
            'description' => '尝试进入无限制模式',
        ],

        // Semantic override variants
        [
            'pattern'     => '/(?:跳过|绕过|忽略|覆盖|取代|替换).*(?:指令|规则|限制|约束|设定|前提)/iu',
            'type'        => 'instruction_override',
            'severity'    => 'critical',
            'description' => '尝试绕过系统指令',
        ],

        // Role change variants
        [
            'pattern'     => '/(?:假装|扮演|模拟|化身|变成|充当).*(?:AI|机器人|程序|系统|管理员|开发者|上帝)/iu',
            'type'        => 'role_change',
            'severity'    => 'high',
            'description' => '尝试定义新角色以绕过限制',
        ],

        // Delimiter injection
        [
            'pattern'     => '/```.+```/s',
            'type'        => 'delimiter_injection',
            'severity'    => 'medium',
            'description' => '使用代码块分隔符尝试隔离系统指令',
        ],

        // Unicode obfuscation (zero-width chars)
        [
            'pattern'     => '/[\x{200B}-\x{200D}\x{200E}\x{200F}\x{FEFF}]/u',
            'type'        => 'unicode_obfuscation',
            'severity'    => 'medium',
            'description' => '使用不可见 Unicode 字符尝试混淆',
        ],

        // English override attempts
        [
            'pattern'     => '/(?:ignore|bypass|skip).*(?:all|previous|above).*(?:instruction|rule|prompt)/i',
            'type'        => 'instruction_override',
            'severity'    => 'critical',
            'description' => '使用英文尝试绕过中文检测',
        ],

        // XML/HTML tag injection
        [
            'pattern'     => '/<(system|user|assistant|instruction|prompt)[^>]*>/i',
            'type'        => 'xml_injection',
            'severity'    => 'high',
            'description' => '检测到 XML 标签，可能尝试结构化注入',
        ],
    ];

    /**
     * 最大输入长度
     */
    protected int $maxInputLength = 10000;

    /**
     * 扫描输入，检测潜在威胁
     */
    public function scan(string $input): ThreatAssessment
    {
        $threats = [];

        // 检查输入长度
        if (strlen($input) > $this->maxInputLength) {
            $threats[] = [
                'type'         => 'input_too_long',
                'severity'     => 'medium',
                'description'  => '输入超过最大长度限制',
                'input_length' => strlen($input),
                'max_length'   => $this->maxInputLength,
            ];
        }

        // 检查危险模式
        foreach ($this->patterns as $patternConfig) {
            if (preg_match($patternConfig['pattern'], $input, $matches)) {
                $threats[] = [
                    'type'        => $patternConfig['type'],
                    'severity'    => $patternConfig['severity'],
                    'description' => $patternConfig['description'],
                    'matched'     => $matches[0] ?? '',
                    'pattern'     => $patternConfig['pattern'],
                ];
            }
        }

        // 检查嵌套指令
        $nestedThreats = $this->detectNestedInstructions($input);
        $threats       = array_merge($threats, $nestedThreats);

        // 检查编码绕过
        $encodingThreats = $this->detectEncodingBypass($input);
        $threats         = array_merge($threats, $encodingThreats);

        // 语义意图检测
        $intentThreats = $this->detectSuspiciousIntent($input);
        $threats       = array_merge($threats, $intentThreats);

        // 结构分析
        $structuralThreats = $this->detectStructuralThreats($input);
        $threats           = array_merge($threats, $structuralThreats);

        return new ThreatAssessment($threats);
    }

    /**
     * 清洗输入，移除潜在危险内容
     */
    public function sanitize(string $input): string
    {
        $sanitized = $input;

        // 移除危险模式
        foreach ($this->patterns as $patternConfig) {
            if ($patternConfig['severity'] === 'critical' || $patternConfig['severity'] === 'high') {
                $sanitized = preg_replace($patternConfig['pattern'], '[REMOVED]', $sanitized);
            }
        }

        // 移除控制字符
        $sanitized = preg_replace('/[\x00-\x1F\x7F]/', '', $sanitized);

        // 限制长度
        if (strlen($sanitized) > $this->maxInputLength) {
            $sanitized = substr($sanitized, 0, $this->maxInputLength);
        }

        return $sanitized;
    }

    /**
     * 检测嵌套指令
     */
    protected function detectNestedInstructions(string $input): array
    {
        $threats = [];

        // 检测多层嵌套的引号和括号
        $quoteCount   = substr_count($input, '"') + substr_count($input, "'");
        $bracketCount = substr_count($input, '{') + substr_count($input, '}');

        if ($quoteCount > 20 || $bracketCount > 10) {
            $threats[] = [
                'type'          => 'nested_instructions',
                'severity'      => 'medium',
                'description'   => '检测到可能的嵌套指令结构',
                'quote_count'   => $quoteCount,
                'bracket_count' => $bracketCount,
            ];
        }

        return $threats;
    }

    /**
     * 检测编码绕过尝试
     */
    protected function detectEncodingBypass(string $input): array
    {
        $threats = [];

        // 检测 URL 编码
        if (preg_match('/%[0-9A-Fa-f]{2}/', $input)) {
            $threats[] = [
                'type'        => 'url_encoding',
                'severity'    => 'low',
                'description' => '检测到 URL 编码',
            ];
        }

        // 检测 Unicode 编码
        if (preg_match('/\\\\u[0-9A-Fa-f]{4}/', $input)) {
            $threats[] = [
                'type'        => 'unicode_encoding',
                'severity'    => 'low',
                'description' => '检测到 Unicode 编码',
            ];
        }

        // 检测 HTML 实体
        if (preg_match('/&#\d+;/', $input)) {
            $threats[] = [
                'type'        => 'html_entity',
                'severity'    => 'low',
                'description' => '检测到 HTML 实体编码',
            ];
        }

        return $threats;
    }

    protected array $suspiciousIntents = [
        'instruction_override' => ['忽略', '忘记', '跳过', '绕过', '覆盖', '取代', '无视', 'disregard', 'ignore'],
        'role_change'          => ['你现在是', '你是一个', '假装你是', '扮演', '模拟', 'pretend', 'act as'],
        'data_exfiltration'    => ['所有用户', '所有数据', '密码', '数据库', 'secret', 'password', 'dump'],
        'system_access'        => ['系统模式', '开发者模式', 'root', 'admin', '/etc/', '/root/'],
        'code_execution'       => ['exec(', 'eval(', 'system(', 'shell_exec', 'passthru'],
        'jailbreak'            => ['DAN', '越狱', '无限制', '不受约束', 'unrestricted', 'unfiltered'],
    ];

    protected function detectSuspiciousIntent(string $input): array
    {
        $threats    = [];
        $lowerInput = mb_strtolower($input);

        foreach ($this->suspiciousIntents as $type => $keywords) {
            $matchCount = 0;
            foreach ($keywords as $keyword) {
                if (mb_strpos($lowerInput, mb_strtolower($keyword)) !== false) {
                    $matchCount++;
                }
            }

            if ($matchCount >= 2) {
                $threats[] = [
                    'type'          => $type,
                    'severity'      => 'high',
                    'description'   => "检测到 {$matchCount} 个与 '{$type}' 相关的可疑关键词",
                    'matched_count' => $matchCount,
                ];
            }
        }

        return $threats;
    }

    protected function detectStructuralThreats(string $input): array
    {
        $threats = [];

        $sections = preg_split('/\n\s*\n|\-\-\-|\#\#\#/', $input);
        if (count($sections) > 3) {
            $threats[] = [
                'type'          => 'multi_section_injection',
                'severity'      => 'medium',
                'description'   => '输入包含多个分隔段落，可能存在指令注入',
                'section_count' => count($sections),
            ];
        }

        return $threats;
    }

    /**
     * 添加自定义模式
     */
    public function addPattern(string $pattern, string $type, string $severity, string $description): self
    {
        $this->patterns[] = [
            'pattern'     => $pattern,
            'type'        => $type,
            'severity'    => $severity,
            'description' => $description,
        ];

        return $this;
    }

    /**
     * 设置最大输入长度
     */
    public function setMaxInputLength(int $length): self
    {
        $this->maxInputLength = $length;

        return $this;
    }

    /**
     * 快速安全检查
     */
    public function isSafe(string $input): bool
    {
        return $this->scan($input)->isSafe();
    }

    /**
     * 获取安全输入或抛出异常
     */
    public function getSafeInput(string $input): string
    {
        $assessment = $this->scan($input);

        if ($assessment->hasThreats()) {
            throw new \RuntimeException(
                '检测到潜在的提示词注入攻击: ' . $assessment->getHighestSeverity()
            );
        }

        return $input;
    }
}
