<?php

/**
 * AI Chat widget UI copy (admin.ai.ui.*)
 *
 * 插件扩展：plugins/{PluginCode}/Lang/{locale}/admin/ai_ui.php
 *          或在 plugins/.../admin/ai.php 中返回 ['ui' => [...]]。
 */

return [
    'common' => [
        'home'        => '首页',
        'yes'         => '是',
        'no'          => '否',
        'copy'        => '复制',
        'confirm'     => '确定',
        'cancel'      => '取消',
        'loading'     => '加载中...',
        'processing'  => '处理中...',
        'field'       => '字段',
        'result'      => '结果',
        'action'      => '操作',
        'empty_dash'  => '-',
        'no_data'     => '暂无数据',
        'confirmed'   => '已确认',
        'cancelled'   => '已取消',
        'submit'      => '提交',
        'no_desc'     => '暂无说明',
        'optional'    => '可选',
    ],

    'aria' => [
        'drawer'           => 'AI Agent 助手',
        'show_menu'        => '显示菜单',
        'hide_menu'        => '隐藏菜单',
        'new_chat'         => '新会话',
        'close'            => '关闭',
        'close_preview'    => '关闭预览',
        'open_assistant'   => '打开 :name',
        'assistant_suffix' => '智能助手',
        'new_messages'     => '有新消息',
    ],

    'navigation' => [
        'groups' => [
            'feature' => '功能',
            'system'  => '系统',
        ],
        'dashboard' => [
            'title'       => '首页',
            'description' => 'AI 工作台首页',
        ],
        'chat' => [
            'title'       => '新对话',
            'description' => '快速开始新的对话',
        ],
        'orders' => [
            'title'       => '订单管理',
            'description' => '购物车订单',
        ],
        'customers' => [
            'title'       => '客户洞察',
            'description' => '客户查询与售后处理',
        ],
        'products' => [
            'title'       => '商品管理',
            'description' => '商品维护与库存管理',
        ],
        'tools' => [
            'title'       => '工具列表',
            'description' => '查看所有可用工具',
        ],
        'history' => [
            'title'       => '历史记录',
            'description' => '查看历史会话记录',
        ],
        'settings' => [
            'title'       => '设置',
            'description' => 'AI 助手设置',
        ],
    ],

    'scenes' => [
        'dashboard' => [
            'title'   => '首页',
            'welcome' => '你好！我是 Beike AI 助手，可以帮助你处理订单、客户和商品相关工作。告诉我具体需求吧。',
        ],
        'chat' => [
            'title'   => '新对话',
            'welcome' => '你好！有什么可以帮助您的吗？比如处理订单状态、查询客户信息，或者维护商品数据。',
        ],
        'orders' => [
            'title'   => '订单管理',
            'welcome' => '你好！我是订单管理助手，可以帮你查询订单、修改订单状态，并跟进订单处理进度。请告诉我需要处理哪笔订单。',
        ],
        'customers' => [
            'title'   => '客户洞察',
            'welcome' => '你好！我是客户管理助手，可以帮你查询客户资料、处理售后和退款。请告诉我需要处理哪位客户。',
        ],
        'products' => [
            'title'   => '商品管理',
            'welcome' => '你好！我是商品管理助手，可以帮你查询、创建、修改商品并检查库存状态。请告诉我需要处理哪个商品。',
        ],
        'default_welcome'     => '你好！有什么可以帮助您的吗？',
        'default_ready_title' => 'AI 助手已就绪',
        'default_ready_hint'  => '输入你的问题或选择下方的快捷操作',
    ],

    'agents' => [
        'admin'            => '智能助手',
        'order-analysis'   => '订单分析',
        'customer-insight' => '客户洞察',
        'product-catalog'  => '商品目录',
    ],

    'dashboard' => [
        'welcome_title'      => '今天我能帮你<br><span class="highlight">做什么？</span>',
        'welcome_subtitle'   => '订单处理、客户洞察、商品巡检——全部通过自然对话快速完成。',
        'search_placeholder' => '询问任何关于店铺的事...',
        'insight_label'      => '洞察',
        'cards'              => [
            'orders_process' => [
                'title'  => '订单处理',
                'desc'   => '查看今天待处理的订单',
                'prompt' => '查询今天待处理的订单',
            ],
            'orders_analysis' => [
                'title'  => '订单分析',
                'desc'   => '查看近7天订单趋势',
                'prompt' => '分析近7天订单趋势',
            ],
            'customers' => [
                'title'  => '客户洞察',
                'desc'   => '查看最近新增的客户',
                'prompt' => '查询最近新增的客户',
            ],
            'products' => [
                'title'  => '商品巡检',
                'desc'   => '查看库存不足的商品',
                'prompt' => '查询库存不足的商品',
            ],
        ],
    ],

    'chat' => [
        'input_placeholder'         => '输入你的问题... (Shift+Enter 换行)',
        'quick_prompts_label'       => '你可以直接这样问',
        'pending_confirmation_hint' => '当前有待确认操作，可点击上方按钮或输入确认/取消',
    ],

    'quick_prompts' => [
        'chat' => [
            'sales-overview'      => '查询今天的销售数据',
            'inventory-overview'  => '查看库存预警',
            'customer-overview'   => '分析客户行为',
            'product-overview'    => '查看热销商品',
        ],
        'products' => [
            'product-detail'           => '查某个商品详情',
            'best-selling-products'    => '看热销商品排行',
            'inventory-alert-products' => '看库存预警商品',
            'optimize-product-copy'    => '优化商品标题和卖点',
        ],
        'orders' => [
            'order-detail' => '查某个订单详情',
            'today-sales'  => '看今天销售统计',
            'order-trend'  => '看最近订单趋势',
            'ship-order'   => '把订单改成已发货',
        ],
        'customers' => [
            'customer-profile'         => '查某个客户资料',
            'top-customers'            => '看高价值客户排行',
            'recent-customer-behavior' => '看客户最近购买行为',
            'refund-request'           => '处理一笔退货申请',
        ],
    ],

    'history' => [
        'clear_all'       => '清空所有记录',
        'clearing'        => '清空中...',
        'empty'           => '暂无历史记录',
        'confirm_title'   => '确认操作',
        'confirm_message' => '确定要清空所有历史记录吗？此操作不可恢复。',
        'clear_failed'    => '清空失败',
        'clear_retry'     => '清空失败，请稍后重试',
    ],

    'settings' => [
        'response_style'      => '回复风格',
        'response_style_desc' => '只影响当前账号下 AI 回答的长短和展开程度，不修改模型本身。',
        'concise'             => '简洁',
        'concise_desc'        => '要点优先，快速回答',
        'balanced'            => '适中',
        'balanced_desc'       => '清晰完整，兼顾效率',
        'detailed'            => '详细',
        'detailed_desc'       => '充分展开，含示例',
        'saved'               => '已保存',
        'save_failed'         => '保存失败',
    ],

    'tools' => [
        'empty' => '当前没有注册任何工具',
    ],

    'confirmation' => [
        'title'                 => '待确认操作',
        'subtitle'              => '请确认以下操作无误后再执行',
        'default_message'       => '该操作需要确认。',
        'confirm_execute'       => '确认执行',
        'pending_write'         => '待确认写入',
        'write_summary'         => '请确认最终写入内容。',
        'value_label'           => '优化内容',
        'candidates_label'      => '候选内容（可选其一）',
        'manual_input_label'    => '手动输入（优先）',
        'manual_placeholder'    => '可直接输入最终要写入的内容',
        'no_candidates'         => '暂无候选内容',
        'form_title'            => '填写信息',
        'apply_to_product'      => '应用到商品',
        'cancel_this'           => '取消本次',
        'confirm_write_product' => '请确认后写入商品',
    ],

    'errors' => [
        'request_timeout'                => '请求超时，请稍后重试。',
        'request_failed'                 => '请求失败：:message',
        'network_failed'                 => '网络连接失败，请稍后重试。',
        'stream_unavailable'             => '流式响应不可用，请稍后重试。',
        'generic_failed'                 => '抱歉，处理请求时出现问题。',
        'operation_failed'               => '操作失败，请稍后重试。',
        'no_data_found'                  => '未查询到数据。',
        'form_config_missing'            => '表单配置缺失，请重新发起创建后再试。',
        'product_name_required'          => '请填写商品名称。',
        'required_fields_missing'        => '请填写所有必填项。',
        'write_config_missing'           => '当前写入配置缺失，请重新生成优化结果后再试。',
        'product_id_missing'             => '缺少商品ID，无法写入。请重新生成优化结果后再试。',
        'write_content_required'         => '请先选择候选内容或输入手动内容。',
        'history_scene_mismatch'         => '该会话不属于当前场景，无法恢复。',
        'history_not_found'              => '会话不存在或已被删除。',
        'history_forbidden'              => '无权访问该会话。',
        'history_unauthenticated'        => '登录已失效，请刷新页面后重试。',
        'history_load_failed'            => '加载历史会话失败，请稍后重试。',
        'history_unknown_scene'          => '无法识别该会话所属场景，暂时无法恢复。',
        'history_invalid_format'         => '历史会话数据格式异常，请稍后重试。',
        'load_scene_config_failed'       => '加载场景配置失败',
        'load_history_failed'            => '加载历史记录失败',
        'load_tools_failed'              => '加载工具列表失败',
        'load_settings_failed'           => '加载设置失败',
        'save_settings_failed'           => '保存设置到后端失败',
        'confirmation_pending_snippet'   => '当前有待确认的写操作',
        'confirmation_not_found_snippet' => '未找到有效的确认操作',
        'confirmation_expired_snippet'   => '确认操作已过期',
        'confirmation_retry_snippet'     => '请重新发起请求',
    ],

    'empty' => [
        'raw_content'       => '暂无原始内容',
        'rich_text_hint'    => '原始内容主要由富文本标签和图片构成',
        'rich_text_badge'   => '富文本',
        'image_count'       => '图片 :count 张',
        'view_raw_html'     => '查看原始HTML',
        'image_unavailable' => '图片不可用',
        'image_load_failed' => '图片加载失败',
        'no_content'        => '暂无内容',
        'address_fallback'  => '地址 :index',
    ],

    'forms' => [
        'product_create' => [
            'title'   => '新建商品',
            'summary' => '请填写商品信息后提交创建。',
            'submit'  => '创建商品',
            'fields'  => [
                'name'        => '商品名称',
                'description' => '商品描述',
                'price'       => '价格',
                'quantity'    => '库存数量',
                'active'      => '立即上架',
            ],
            'placeholders' => [
                'name'        => '请输入商品名称',
                'description' => '可选',
            ],
            'suffix' => [
                'price'    => '元',
                'quantity' => '件',
            ],
        ],
    ],

    'insight' => [
        'unavailable'       => '本周转化率数据暂不可用。',
        'no_data'           => '本周暂无转化数据。',
        'rate_prefix'       => '本周转化率为',
        'no_previous'       => '，暂无上周可对比数据。',
        'flat_prefix'       => '你的转化率与上周持平，当前为',
        'flat_suffix'       => '。继续保持！',
        'up_prefix'         => '你的转化率比上周高出',
        'up_suffix'         => '。干得不错！',
        'down_prefix'       => '你的转化率比上周下降了',
        'down_suffix'       => '。可以再优化一下漏斗。',
    ],
];
