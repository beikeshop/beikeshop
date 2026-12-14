<?php

/**
 * AI Chat widget UI copy (admin.ai.ui.*)
 *
 * 插件扩展：plugins/{PluginCode}/Lang/{locale}/admin/ai_ui.php
 *          或在 plugins/.../admin/ai.php 中返回 ['ui' => [...]]。
 */

return [
    'common' => [
        'home'        => '首頁',
        'yes'         => '是',
        'no'          => '否',
        'copy'        => '複製',
        'confirm'     => '確定',
        'cancel'      => '取消',
        'loading'     => '加載中...',
        'processing'  => '處理中...',
        'field'       => '字段',
        'result'      => '結果',
        'action'      => '操作',
        'empty_dash'  => '-',
        'no_data'     => '暫無數據',
        'confirmed'   => '已確認',
        'cancelled'   => '已取消',
        'submit'      => '提交',
        'no_desc'     => '暫無說明',
        'optional'    => '可選',
    ],

    'aria' => [
        'drawer'           => 'AI Agent 助手',
        'show_menu'        => '顯示菜單',
        'hide_menu'        => '隱藏菜單',
        'new_chat'         => '新會話',
        'close'            => '關閉',
        'close_preview'    => '關閉預覽',
        'open_assistant'   => '打開 :name',
        'assistant_suffix' => '智能助手',
        'new_messages'     => '有新消息',
    ],

    'navigation' => [
        'groups' => [
            'feature' => '功能',
            'system'  => '系統',
        ],
        'dashboard' => [
            'title'       => '首頁',
            'description' => 'AI 工作台首頁',
        ],
        'chat' => [
            'title'       => '新對話',
            'description' => '快速開始新的對話',
        ],
        'orders' => [
            'title'       => '訂單管理',
            'description' => '購物車訂單',
        ],
        'customers' => [
            'title'       => '客戶洞察',
            'description' => '客戶查詢與售後處理',
        ],
        'products' => [
            'title'       => '商品管理',
            'description' => '商品維護與庫存管理',
        ],
        'tools' => [
            'title'       => '工具列表',
            'description' => '查看所有可用工具',
        ],
        'history' => [
            'title'       => '歷史記錄',
            'description' => '查看歷史會話記錄',
        ],
        'settings' => [
            'title'       => '設置',
            'description' => 'AI 助手設置',
        ],
    ],

    'scenes' => [
        'dashboard' => [
            'title'   => '首頁',
            'welcome' => '你好！我是 Beike AI 助手，可以幫助你處理訂單、客戶和商品相關工作。告訴我具體需求吧。',
        ],
        'chat' => [
            'title'   => '新對話',
            'welcome' => '你好！有什麼可以幫助您的嗎？比如處理訂單狀態、查詢客戶信息，或者維護商品數據。',
        ],
        'orders' => [
            'title'   => '訂單管理',
            'welcome' => '你好！我是訂單管理助手，可以幫你查詢訂單、修改訂單狀態，並跟進訂單處理進度。請告訴我需要處理哪筆訂單。',
        ],
        'customers' => [
            'title'   => '客戶洞察',
            'welcome' => '你好！我是客戶管理助手，可以幫你查詢客戶資料、處理售後和退款。請告訴我需要處理哪位客戶。',
        ],
        'products' => [
            'title'   => '商品管理',
            'welcome' => '你好！我是商品管理助手，可以幫你查詢、創建、修改商品並檢查庫存狀態。請告訴我需要處理哪個商品。',
        ],
        'default_welcome'     => '你好！有什麼可以幫助您的嗎？',
        'default_ready_title' => 'AI 助手已就緒',
        'default_ready_hint'  => '輸入你的問題或選擇下方的快捷操作',
    ],

    'agents' => [
        'admin'            => '智能助手',
        'order-analysis'   => '訂單分析',
        'customer-insight' => '客戶洞察',
        'product-catalog'  => '商品目錄',
    ],

    'dashboard' => [
        'welcome_title'      => '今天我能幫你<br><span class="highlight">做什麼？</span>',
        'welcome_subtitle'   => '訂單處理、客戶洞察、商品巡檢——全部通過自然對話快速完成。',
        'search_placeholder' => '詢問任何關於店鋪的事...',
        'insight_label'      => '洞察',
        'cards'              => [
            'orders_process' => [
                'title'  => '訂單處理',
                'desc'   => '查看今天待處理的訂單',
                'prompt' => '查詢今天待處理的訂單',
            ],
            'orders_analysis' => [
                'title'  => '訂單分析',
                'desc'   => '查看近7天訂單趨勢',
                'prompt' => '分析近7天訂單趨勢',
            ],
            'customers' => [
                'title'  => '客戶洞察',
                'desc'   => '查看最近新增的客戶',
                'prompt' => '查詢最近新增的客戶',
            ],
            'products' => [
                'title'  => '商品巡檢',
                'desc'   => '查看庫存不足的商品',
                'prompt' => '查詢庫存不足的商品',
            ],
        ],
    ],

    'chat' => [
        'input_placeholder'         => '輸入你的問題... (Shift+Enter 換行)',
        'quick_prompts_label'       => '你可以直接這樣問',
        'pending_confirmation_hint' => '當前有待確認操作，可點擊上方按鈕或輸入確認/取消',
    ],

    'quick_prompts' => [
        'chat' => [
            'sales-overview'      => '查詢今天的銷售數據',
            'inventory-overview'  => '查看庫存預警',
            'customer-overview'   => '分析客戶行為',
            'product-overview'    => '查看熱銷商品',
        ],
        'products' => [
            'product-detail'           => '查某個商品詳情',
            'best-selling-products'    => '看熱銷商品排行',
            'inventory-alert-products' => '看庫存預警商品',
            'optimize-product-copy'    => '優化商品標題和賣點',
        ],
        'orders' => [
            'order-detail' => '查某個訂單詳情',
            'today-sales'  => '看今天銷售統計',
            'order-trend'  => '看最近訂單趨勢',
            'ship-order'   => '把訂單改成已發貨',
        ],
        'customers' => [
            'customer-profile'         => '查某個客戶資料',
            'top-customers'            => '看高價值客戶排行',
            'recent-customer-behavior' => '看客戶最近購買行為',
            'refund-request'           => '處理一筆退貨申請',
        ],
    ],

    'history' => [
        'clear_all'       => '清空所有記錄',
        'clearing'        => '清空中...',
        'empty'           => '暫無歷史記錄',
        'confirm_title'   => '確認操作',
        'confirm_message' => '確定要清空所有歷史記錄嗎？此操作不可恢復。',
        'clear_failed'    => '清空失敗',
        'clear_retry'     => '清空失敗，請稍後重試',
    ],

    'settings' => [
        'response_style'      => '回復風格',
        'response_style_desc' => '只影響當前賬號下 AI 回答的長短和展開程度，不修改模型本身。',
        'concise'             => '簡潔',
        'concise_desc'        => '要點優先，快速回答',
        'balanced'            => '適中',
        'balanced_desc'       => '清晰完整，兼顧效率',
        'detailed'            => '詳細',
        'detailed_desc'       => '充分展開，含示例',
        'saved'               => '已保存',
        'save_failed'         => '保存失敗',
    ],

    'tools' => [
        'empty' => '當前沒有註冊任何工具',
    ],

    'confirmation' => [
        'title'                 => '待確認操作',
        'subtitle'              => '請確認以下操作無誤後再執行',
        'default_message'       => '該操作需要確認。',
        'confirm_execute'       => '確認執行',
        'pending_write'         => '待確認寫入',
        'write_summary'         => '請確認最終寫入內容。',
        'value_label'           => '優化內容',
        'candidates_label'      => '候選內容（可選其一）',
        'manual_input_label'    => '手動輸入（優先）',
        'manual_placeholder'    => '可直接輸入最終要寫入的內容',
        'no_candidates'         => '暫無候選內容',
        'form_title'            => '填寫信息',
        'apply_to_product'      => '應用到商品',
        'cancel_this'           => '取消本次',
        'confirm_write_product' => '請確認後寫入商品',
    ],

    'errors' => [
        'request_timeout'                => '請求超時，請稍後重試。',
        'request_failed'                 => '請求失敗：:message',
        'network_failed'                 => '網絡連接失敗，請稍後重試。',
        'stream_unavailable'             => '流式響應不可用，請稍後重試。',
        'generic_failed'                 => '抱歉，處理請求時出現問題。',
        'operation_failed'               => '操作失敗，請稍後重試。',
        'no_data_found'                  => '未查詢到數據。',
        'form_config_missing'            => '表單配置缺失，請重新發起創建後再試。',
        'product_name_required'          => '請填寫商品名稱。',
        'required_fields_missing'        => '請填寫所有必填項。',
        'write_config_missing'           => '當前寫入配置缺失，請重新生成優化結果後再試。',
        'product_id_missing'             => '缺少商品ID，無法寫入。請重新生成優化結果後再試。',
        'write_content_required'         => '請先選擇候選內容或輸入手動內容。',
        'history_scene_mismatch'         => '該會話不屬於當前場景，無法恢復。',
        'history_not_found'              => '會話不存在或已被刪除。',
        'history_forbidden'              => '無權訪問該會話。',
        'history_unauthenticated'        => '登錄已失效，請刷新頁面後重試。',
        'history_load_failed'            => '加載歷史會話失敗，請稍後重試。',
        'history_unknown_scene'          => '無法識別該會話所屬場景，暫時無法恢復。',
        'history_invalid_format'         => '歷史會話數據格式異常，請稍後重試。',
        'load_scene_config_failed'       => '加載場景配置失敗',
        'load_history_failed'            => '加載歷史記錄失敗',
        'load_tools_failed'              => '加載工具列表失敗',
        'load_settings_failed'           => '加載設置失敗',
        'save_settings_failed'           => '保存設置到後端失敗',
        'confirmation_pending_snippet'   => '當前有待確認的寫操作',
        'confirmation_not_found_snippet' => '未找到有效的確認操作',
        'confirmation_expired_snippet'   => '確認操作已過期',
        'confirmation_retry_snippet'     => '請重新發起請求',
    ],

    'empty' => [
        'raw_content'       => '暫無原始內容',
        'rich_text_hint'    => '原始內容主要由富文本標籤和圖片構成',
        'rich_text_badge'   => '富文本',
        'image_count'       => '圖片 :count 張',
        'view_raw_html'     => '查看原始HTML',
        'image_unavailable' => '圖片不可用',
        'image_load_failed' => '圖片加載失敗',
        'no_content'        => '暫無內容',
        'address_fallback'  => '地址 :index',
    ],

    'forms' => [
        'product_create' => [
            'title'   => '新建商品',
            'summary' => '請填寫商品信息後提交創建。',
            'submit'  => '創建商品',
            'fields'  => [
                'name'        => '商品名稱',
                'description' => '商品描述',
                'price'       => '價格',
                'quantity'    => '庫存數量',
                'active'      => '立即上架',
            ],
            'placeholders' => [
                'name'        => '請輸入商品名稱',
                'description' => '可選',
            ],
            'suffix' => [
                'price'    => '元',
                'quantity' => '件',
            ],
        ],
    ],

    'insight' => [
        'unavailable'       => '本周轉化率數據暫不可用。',
        'no_data'           => '本周暫無轉化數據。',
        'rate_prefix'       => '本周轉化率為',
        'no_previous'       => '，暫無上周可對比數據。',
        'flat_prefix'       => '你的轉化率與上周持平，當前為',
        'flat_suffix'       => '。繼續保持！',
        'up_prefix'         => '你的轉化率比上周高出',
        'up_suffix'         => '。幹得不錯！',
        'down_prefix'       => '你的轉化率比上周下降了',
        'down_suffix'       => '。可以再優化一下漏斗。',
    ],
];
