<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default AI Provider Names
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the AI providers below should be the
    | default for AI operations when no explicit provider is provided
    | for the operation. This should be any provider defined below.
    |
    */

    'default'                   => env('AI_DEFAULT_PROVIDER', 'openai'),
    'default_for_images'        => 'gemini',
    'default_for_audio'         => 'openai',
    'default_for_transcription' => 'openai',
    'default_for_embeddings'    => env('AI_DEFAULT_EMBEDDING_PROVIDER', 'openai'),
    'default_for_reranking'     => 'cohere',

    /*
    |--------------------------------------------------------------------------
    | Caching
    |--------------------------------------------------------------------------
    |
    | Below you may configure caching strategies for AI related operations
    | such as embedding generation. You are free to adjust these values
    | based on your application's available caching stores and needs.
    |
    */

    'caching' => [
        'embeddings' => [
            'cache' => false,
            'store' => env('CACHE_STORE', 'database'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Providers
    |--------------------------------------------------------------------------
    |
    | Below are each of your AI providers defined for this application. Each
    | represents an AI provider and API key combination which can be used
    | to perform tasks like text, image, and audio creation via agents.
    |
    */

    'providers' => [
        'anthropic' => [
            'driver' => 'anthropic',
            'key'    => env('ANTHROPIC_API_KEY'),
        ],

        'azure' => [
            'driver'               => 'azure',
            'key'                  => env('AZURE_OPENAI_API_KEY'),
            'url'                  => env('AZURE_OPENAI_URL'),
            'api_version'          => env('AZURE_OPENAI_API_VERSION', '2024-10-21'),
            'deployment'           => env('AZURE_OPENAI_DEPLOYMENT', 'gpt-4o'),
            'embedding_deployment' => env('AZURE_OPENAI_EMBEDDING_DEPLOYMENT', 'text-embedding-3-small'),
        ],

        'cohere' => [
            'driver' => 'cohere',
            'key'    => env('COHERE_API_KEY'),
        ],

        'deepseek' => [
            'driver' => 'deepseek',
            'key'    => env('DEEPSEEK_API_KEY'),
        ],

        'eleven' => [
            'driver' => 'eleven',
            'key'    => env('ELEVENLABS_API_KEY'),
        ],

        'gemini' => [
            'driver' => 'gemini',
            'key'    => env('GEMINI_API_KEY'),
        ],

        'groq' => [
            'driver' => 'groq',
            'key'    => env('GROQ_API_KEY'),
        ],

        'jina' => [
            'driver' => 'jina',
            'key'    => env('JINA_API_KEY'),
        ],

        'mistral' => [
            'driver' => 'mistral',
            'key'    => env('MISTRAL_API_KEY'),
        ],

        'ollama' => [
            'driver' => 'ollama',
            'key'    => env('OLLAMA_API_KEY', ''),
            'url'    => env('OLLAMA_BASE_URL', 'http://localhost:11434'),
            'models' => [
                'text' => [
                    'default'  => env('OLLAMA_MODEL', ''),
                    'cheapest' => env('OLLAMA_CHEAPEST_MODEL', ''),
                    'smartest' => env('OLLAMA_SMARTEST_MODEL', ''),
                ],
                'embeddings' => [
                    'default'    => env('OLLAMA_EMBEDDING_MODEL', ''),
                    'dimensions' => 768,
                ],
            ],
        ],

        'openai' => [
            'driver' => 'openai',
            'key'    => env('OPENAI_API_KEY'),
            'url'    => env('OPENAI_URL', 'https://api.openai.com/v1'),
        ],

        'openrouter' => [
            'driver' => 'openrouter',
            'key'    => env('OPENROUTER_API_KEY'),
        ],

        'voyageai' => [
            'driver' => 'voyageai',
            'key'    => env('VOYAGEAI_API_KEY'),
        ],

        'xai' => [
            'driver' => 'xai',
            'key'    => env('XAI_API_KEY'),
        ],
    ],

    'cache_store' => env('AI_CACHE_STORE', env('CACHE_STORE', 'file')),

    'chat' => [
        'enabled'     => env('AI_CHAT_ENABLED', true),
        'max_history' => 50,
        'timeout'     => 60,
    ],

    'notifications' => [
        'low_stock_threshold' => (int) env('AI_LOW_STOCK_THRESHOLD', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tool Flow (Human-in-the-loop)
    |--------------------------------------------------------------------------
    |
    | 固定规则：
    | - 查询/读取类操作：无需确认
    | - 新增/修改/删除类操作：必须确认
    |
    | Core 工具写在下方 tools 中；插件通过 hook_filter('ai.tool_flow.tools', $tools) 扩展。
    | 合并逻辑见 Beike\Ai\Support\AiToolFlowConfig。
    |
    */
    'tool_flow' => [
        'default_ttl' => 600,
        // cache：仅 Cache + confirmation_id 索引（默认）；legacy：Cache + Session + File 三存储（回滚用）
        'confirmation_storage'   => env('AI_CONFIRMATION_STORAGE', 'cache'),
        'operation_confirmation' => [
            'query'    => false,
            'read'     => false,
            'list'     => false,
            'detail'   => false,
            'create'   => true,
            'update'   => true,
            'delete'   => true,
            'optimize' => true,
        ],
        'tools' => [
            'product_list' => [
                'operation' => 'list',
            ],
            'product_detail' => [
                'operation' => 'detail',
            ],
            'product_create' => [
                'operation'    => 'create',
                'confirmation' => [
                    'fields'  => ['name', 'price', 'quantity', 'active', 'images'],
                    'message' => '将创建商品，请确认后执行。',
                ],
            ],
            'product_update' => [
                'operation'    => 'update',
                'confirmation' => [
                    'fields'  => ['product_id', 'name', 'price', 'quantity', 'description'],
                    'message' => '将更新商品信息，请确认后执行。',
                ],
            ],
            'product_delete' => [
                'operation'    => 'delete',
                'confirmation' => [
                    'fields'  => ['product_id', 'id'],
                    'message' => '将删除商品，请确认后执行。',
                ],
            ],
            'product_analytics' => [
                'operation' => 'read',
            ],
            'product_optimization' => [
                'operation'    => 'optimize',
                'confirmation' => [
                    'required' => true,
                    'fields'   => ['product_id', 'optimize_field', 'optimization_goal'],
                    'message'  => '将执行商品文案优化，请确认后继续。',
                ],
            ],
            'order_query' => [
                'operation' => 'query',
            ],
            'order_analytics' => [
                'operation' => 'read',
            ],
            'order_trend' => [
                'operation' => 'read',
            ],
            'order_status_update' => [
                'operation'    => 'update',
                'confirmation' => [
                    'fields'  => ['order_id', 'order_number', 'status', 'comment'],
                    'message' => '将更新订单状态，请确认后执行。',
                ],
            ],
            'customer_query' => [
                'operation' => 'query',
            ],
            'customer_analytics' => [
                'operation' => 'read',
            ],
            'customer_behavior' => [
                'operation' => 'read',
            ],
            'customer_create' => [
                'operation'    => 'create',
                'confirmation' => [
                    'fields'  => ['name', 'email', 'customer_group_id', 'status', 'active'],
                    'message' => '将创建客户，请确认后执行。',
                ],
            ],
            'customer_update' => [
                'operation'    => 'update',
                'confirmation' => [
                    'fields'  => ['customer_id', 'name', 'email', 'password', 'customer_group_id', 'status', 'active'],
                    'message' => '将更新客户信息，请确认后执行。',
                ],
            ],
            'customer_delete' => [
                'operation'    => 'delete',
                'confirmation' => [
                    'fields'  => ['customer_id', 'id'],
                    'message' => '将删除客户，请确认后执行。',
                ],
            ],
            'customer_wishlist' => [
                'operation'            => 'read',
                'action_operation_map' => [
                    'list'   => 'list',
                    'add'    => 'update',
                    'remove' => 'delete',
                ],
                'confirmation' => [
                    'fields'  => ['customer_id', 'product_id', 'action'],
                    'message' => '将变更客户收藏关系，请确认后执行。',
                ],
            ],
            'customer_rma' => [
                'operation' => 'read',
            ],
            'refund_process' => [
                'operation'    => 'update',
                'confirmation' => [
                    'fields'  => ['order_id', 'type', 'product_id', 'quantity', 'amount', 'reason', 'comment'],
                    'message' => '将处理退款/售后流程，请确认后执行。',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Intent Guard — 纯数字输入路由
    |--------------------------------------------------------------------------
    |
    | 用户仅输入数字（如 "28"）时，按 scene 映射到对应工具的 ID 参数。
    | 未配置 scene 时不做强制路由，交由 Agent / 分类器处理。
    |
    | 插件通过 hook_filter('ai.intent_guard.numeric_routes', $routes) 扩展。
    | 合并逻辑见 Beike\Ai\Support\AiIntentGuardConfig。
    |
    | 字段说明：
    | - tool: 目标工具名
    | - param: 数字写入的参数键（如 product_id、order_id、page_id）
    | - context: 可选，product 表示启用商品域守卫（优化承接、缺 ID 提示等）
    | - confidence: 可选，强制路由时的最低置信度（默认 0.97）
    | - reason: 可选，路由理由模板，支持 {id}、{tool}、{param} 占位符
    |
    */
    'intent_guard' => [
        'numeric_routes' => [
            'product-catalog' => [
                'tool'       => 'product_detail',
                'param'      => 'product_id',
                'context'    => 'product',
                'confidence' => 0.97,
                'reason'     => 'guard: 纯数字输入按商品ID查询详情，路由 {tool}',
            ],
            'admin' => [
                'tool'       => 'product_detail',
                'param'      => 'product_id',
                'context'    => 'product',
                'confidence' => 0.97,
                'reason'     => 'guard: 纯数字输入按商品ID查询详情，路由 {tool}',
            ],
            'order-analysis' => [
                'tool'       => 'order_query',
                'param'      => 'order_id',
                'confidence' => 0.97,
                'reason'     => 'guard: 纯数字输入按订单ID查询，路由 {tool}',
            ],
            'customer-insight' => [
                'tool'       => 'customer_query',
                'param'      => 'customer_id',
                'confidence' => 0.97,
                'reason'     => 'guard: 纯数字输入按客户ID查询，路由 {tool}',
            ],
        ],

        'guard_excluded_scenes' => [
            'customer-insight',
            'order-analysis',
        ],

        /*
        | 以下配置可选；未配置时使用 AiIntentGuardConfig 内置默认值。
        | 插件可通过 hook_filter 扩展 response_sanitizers / field_inference / write_intent_keywords 等。
        */
        'response_sanitizers'      => [],
        'field_inference'          => [],
        'write_intent_keywords'    => [],
        'order_keywords'           => [],
        'customer_keywords'        => [],
        'missing_id_prompts'       => [],
        'vague_product_references' => [],
        'history_context_limit'    => 12,

        /*
        | HITL 确认/取消语义（与业务写操作指令区分，避免「改为已取消」等误判）
        */
        'confirmation_semantics' => [
            'confirm_exact'               => ['确认', '确认执行', '是', 'yes', '应用结果', '应用优化结果'],
            'confirm_max_length'          => 24,
            'cancel_exact'                => ['取消', '取消操作', '不', '否', 'no', '取消确认'],
            'cancel_fuzzy_exclude_labels' => [
                '已取消', '取消订单', '改成已取消', '改为已取消', '设为已取消',
                '已支付', '已发货', '已完成', '退款中',
            ],
            'confirm_fuzzy_exclude_patterns' => ['帮我', '请', '是否', '一下', '吗', '能不能'],
        ],
    ],

    'memory' => [
        'vector_enabled'     => env('AI_VECTOR_MEMORY_ENABLED', false),
        'default_strategy'   => env('AI_MEMORY_STRATEGY', 'conversation'),
        'max_messages'       => env('AI_MEMORY_MAX_MESSAGES', 50),
        'cache_ttl'          => env('AI_MEMORY_CACHE_TTL', 604800),
        'cache_prefix'       => env('AI_MEMORY_CACHE_PREFIX', 'ai_memory_conversation_'),
        'embedding_provider' => env('AI_EMBEDDING_PROVIDER', 'ollama'),
        'embedding_model'    => env('AI_EMBEDDING_MODEL', ''),
        'vector_dimension'   => env('AI_MEMORY_VECTOR_DIMENSION', 768),
    ],

    'security' => [
        'pii_detection'       => env('AI_PII_DETECTION', true),
        'pii_redaction'       => env('AI_PII_REDACTION', 'partial'),
        'injection_detection' => env('AI_INJECTION_DETECTION', true),
    ],

    'tracing' => [
        'enabled'     => env('AI_TRACING_ENABLED', true),
        'sample_rate' => env('AI_TRACING_SAMPLE_RATE', 1.0),
    ],

    'metrics' => [
        'enabled' => env('AI_METRICS_ENABLED', true),
        'prefix'  => env('AI_METRICS_PREFIX', 'ai'),
    ],

    'quota' => [
        'default_token_limit'      => env('AI_QUOTA_TOKEN_LIMIT', 100000),
        'default_request_limit'    => env('AI_QUOTA_REQUEST_LIMIT', 1000),
        'default_concurrent_limit' => env('AI_QUOTA_CONCURRENT_LIMIT', 10),
    ],

    'alerts' => [
        'enabled'  => env('AI_ALERTS_ENABLED', true),
        'channels' => [],
    ],

    'context_window' => [
        'max_tokens' => env('AI_CONTEXT_MAX_TOKENS', 4096),
    ],

    'beike_providers' => [
        'qwen' => [
            'driver' => 'openai',
            'protocol' => 'openai_chat_completions',
            'key'    => env('QWEN_API_KEY', ''),
            'url'    => env('QWEN_API_URL', 'https://dashscope.aliyuncs.com/compatible-mode/v1'),
            'name'   => '通义千问',
            'models' => [],
        ],
        'openai' => [
            'driver' => 'openai',
            'protocol' => 'openai_chat_completions',
            'key' => env('OPENAI_API_KEY', ''),
            'url' => env('OPENAI_URL', 'https://api.openai.com/v1'),
            'name' => 'OpenAI',
            'models' => [],
        ],
        'zhipu' => [
            'driver' => 'openai',
            'protocol' => 'openai_chat_completions',
            'key'    => env('ZHIPU_API_KEY', ''),
            'url'    => env('ZHIPU_API_URL', 'https://open.bigmodel.cn/api/paas/v4'),
            'name'   => '智谱清言',
            'models' => [],
        ],
        'kimi' => [
            'driver' => 'openai',
            'protocol' => 'openai_chat_completions',
            'key'    => env('KIMI_API_KEY', ''),
            'url'    => env('KIMI_API_URL', 'https://api.moonshot.cn/v1'),
            'name'   => 'Kimi',
            'models' => [],
        ],
    ],

    'mcp' => [
        'enabled' => env('AI_MCP_ENABLED', true),
        'servers' => [
            'products' => [
                'name'        => 'BeikeShop Products',
                'description' => 'Product management tools',
                'version'     => '1.0.0',
                'tools'       => ['product_list', 'product_detail', 'product_create', 'product_update', 'product_delete', 'product_image_upload'],
            ],
            'orders' => [
                'name'        => 'BeikeShop Orders',
                'description' => 'Order management and analysis tools',
                'version'     => '1.0.0',
                'tools'       => ['order_query', 'order_analytics', 'order_trend', 'order_status_update'],
            ],
            'customers' => [
                'name'        => 'BeikeShop Customers',
                'description' => 'Customer insight and service tools',
                'version'     => '1.0.0',
                'tools'       => [
                    'customer_query',
                    'customer_create',
                    'customer_update',
                    'customer_delete',
                    'customer_analytics',
                    'customer_behavior',
                    'customer_wishlist',
                    'customer_rma',
                    'refund_process',
                ],
            ],
        ],
        'external' => [],
    ],

    'circuit_breaker' => [
        'failure_threshold' => 5,
        'recovery_timeout'  => 60,
        'success_threshold' => 3,
    ],

    'intent' => [
        'confidence' => [
            'high'   => 0.85,   // 直接执行阈值
            'medium' => 0.60,   // 确认阈值
        ],
        'cache_ttl' => 300,     // 意图识别缓存 TTL（秒）
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Field Labels (结构化消息字段翻译)
    |--------------------------------------------------------------------------
    |
    | 字段名通过 lang 文件解析（AI 专用键见 lang/{locale}/admin/ai.php）。
    | 插件可在 plugins/{PluginCode}/Lang/{locale}/admin/ai.php 与 ai_ui.php 扩展。
    | 命名空间优先级见 key_namespaces，默认以 admin.ai.field 为首。
    | client_keys / client_value_maps 用于注入前端 AiFieldLabels 字典。
    | 可通过 hook_filter('ai.ui.field_labels', $dictionary) 或 hook_filter('ai.lang.extensions', $extensions, $locale) 扩展。
    |
    */
    'field_labels' => [
        'ai_lang_prefix' => 'admin.ai',
        'key_namespaces' => [
            'admin.ai.field',
            'order',
            'admin.order',
            'customer',
            'product',
            'common',
        ],
        'value_namespaces_by_key' => [
            'status'     => ['order', 'customer'],
            'old_status' => ['order'],
            'new_status' => ['order'],
            'active'     => ['product', 'common'],
            'notify'     => ['common'],
        ],
        'client_keys' => [
            'id', 'product_id', 'order_id', 'customer_id',
            'number', 'order_number', 'customer', 'total', 'status',
            'created_at', 'updated_at', 'products', 'quantity', 'price',
            'name', 'title', 'items', 'page', 'last_page',
            'email', 'phone', 'total_spent', 'addresses', 'address',
            'city', 'zipcode', 'order_count', 'sku', 'stock', 'brand',
            'image', 'active', 'notify', 'old_status', 'new_status',
            'express_code', 'express_number', 'reason', 'remark', 'comment',
            'type', 'action', 'value', 'success', 'description', 'content',
            'field', 'field_name', 'original', 'optimized', 'reasons',
            'highlights', 'goal', 'total_amount', 'conversion_rate',
        ],
        'client_value_maps' => [
            'status'     => ['unpaid', 'paid', 'shipped', 'completed', 'cancelled', 'refunding', 'pending', 'approved', 'rejected'],
            'old_status' => ['unpaid', 'paid', 'shipped', 'completed', 'cancelled', 'refunding'],
            'new_status' => ['unpaid', 'paid', 'shipped', 'completed', 'cancelled', 'refunding'],
            'active'     => ['true', 'false', '1', '0'],
            'notify'     => ['true', 'false', '1', '0'],
        ],
    ],

];
