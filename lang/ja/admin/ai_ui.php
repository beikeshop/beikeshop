<?php

/**
 * AI Chat widget UI copy (admin.ai.ui.*)
 *
 * 插件扩展：plugins/{PluginCode}/Lang/{locale}/admin/ai_ui.php
 *          或在 plugins/.../admin/ai.php 中返回 ['ui' => [...]]。
 */

return [
    'common' => [
        'home'        => 'ホーム',
        'yes'         => 'はい',
        'no'          => 'いいえ',
        'copy'        => 'コピー',
        'confirm'     => '確認',
        'cancel'      => 'キャンセル',
        'loading'     => '読み込み中...',
        'processing'  => '処理中...',
        'field'       => 'フィールド',
        'result'      => '結果',
        'action'      => 'アクション',
        'empty_dash'  => '-',
        'no_data'     => 'データなし',
        'confirmed'   => '確認済み',
        'cancelled'   => 'キャンセル済み',
        'submit'      => '送信',
        'no_desc'     => '説明なし',
        'optional'    => 'オプション',
    ],

    'aria' => [
        'drawer'           => 'AIアシスタント',
        'show_menu'        => 'メニューを表示',
        'hide_menu'        => 'メニューを非表示',
        'new_chat'         => '新しいチャット',
        'close'            => '閉じる',
        'close_preview'    => 'プレビューを閉じる',
        'open_assistant'   => ':nameを開く',
        'assistant_suffix' => 'スマートアシスタント',
        'new_messages'     => '新しいメッセージ',
    ],

    'navigation' => [
        'groups' => [
            'feature' => '機能',
            'system'  => 'システム',
        ],
        'dashboard' => [
            'title'       => 'ホーム',
            'description' => 'AIワークスペース',
        ],
        'chat' => [
            'title'       => '新しいチャット',
            'description' => 'すばやく新しい会話を開始',
        ],
        'orders' => [
            'title'       => '注文',
            'description' => 'カートと注文管理',
        ],
        'customers' => [
            'title'       => '顧客洞察',
            'description' => '顧客検索とアフターサービス',
        ],
        'products' => [
            'title'       => '商品',
            'description' => '商品管理と在庫',
        ],
        'tools' => [
            'title'       => 'ツール',
            'description' => '利用可能なすべてのツールを表示',
        ],
        'history' => [
            'title'       => '履歴',
            'description' => '過去の会話を表示',
        ],
        'settings' => [
            'title'       => '設定',
            'description' => 'AIアシスタント設定',
        ],
    ],

    'scenes' => [
        'dashboard' => [
            'title'   => 'ホーム',
            'welcome' => 'こんにちは！私はBeike AIアシスタントです。注文、顧客、商品に関することをお手伝いできます。何かお困りですか？',
        ],
        'chat' => [
            'title'   => '新しいチャット',
            'welcome' => 'こんにちは！何かお手伝いできますか？例：注文ステータス、顧客検索、商品更新など',
        ],
        'orders' => [
            'title'   => '注文',
            'welcome' => 'こんにちは！私は注文アシスタントです。注文検索、ステータス更新、進行状況追跡ができます。どの注文を処理しますか？',
        ],
        'customers' => [
            'title'   => '顧客洞察',
            'welcome' => 'こんにちは！私は顧客アシスタントです。プロフィール検索、アフターサービス、返金処理ができます。どの顧客を処理しますか？',
        ],
        'products' => [
            'title'   => '商品',
            'welcome' => 'こんにちは！私は商品アシスタントです。商品検索、作成、更新、在庫確認ができます。どの商品を処理しますか？',
        ],
        'default_welcome'     => 'こんにちは！何かお手伝いできますか？',
        'default_ready_title' => 'AIアシスタントが準備完了',
        'default_ready_hint'  => '質問を入力するか、下のクイックアクションを選択',
    ],

    'agents' => [
        'admin'            => 'スマートアシスタント',
        'order-analysis'   => '注文分析',
        'customer-insight' => '顧客洞察',
        'product-catalog'  => '商品カタログ',
    ],

    'dashboard' => [
        'welcome_title'      => '今日は何を<br><span class="highlight">お手伝いしますか？</span>',
        'welcome_subtitle'   => '注文、顧客洞察、商品確認 - すべて自然な会話で行えます。',
        'search_placeholder' => 'お店について何か質問...',
        'insight_label'      => '洞察',
        'cards'              => [
            'orders_process' => [
                'title'  => '注文処理',
                'desc'   => '今日の保留注文を表示',
                'prompt' => '今日の保留注文を表示',
            ],
            'orders_analysis' => [
                'title'  => '注文分析',
                'desc'   => '過去7日間の注文トレンドを表示',
                'prompt' => '過去7日間の注文トレンドを分析',
            ],
            'customers' => [
                'title'  => '顧客洞察',
                'desc'   => '最近追加された顧客を表示',
                'prompt' => '最近追加された顧客を表示',
            ],
            'products' => [
                'title'  => '商品確認',
                'desc'   => '在庫の少ない商品を表示',
                'prompt' => '在庫の少ない商品を表示',
            ],
        ],
    ],

    'chat' => [
        'input_placeholder'         => '質問を入力... (Shift+Enterで改行)',
        'quick_prompts_label'       => 'このように質問できます',
        'pending_confirmation_hint' => '保留中の確認があります。上のボタンを使用するか、confirm/cancelと入力してください。',
    ],

    'quick_prompts' => [
        'chat' => [
            'sales-overview'      => '今日の販売データを表示',
            'inventory-overview'  => '在庫不足アラートを表示',
            'customer-overview'   => '顧客行動を分析',
            'product-overview'    => 'ベストセラー商品を表示',
        ],
        'products' => [
            'product-detail'           => '商品を検索',
            'best-selling-products'    => 'ベストセラー商品を表示',
            'inventory-alert-products' => '在庫不足商品を表示',
            'optimize-product-copy'    => '商品タイトルとセールスポイントを最適化',
        ],
        'orders' => [
            'order-detail' => '注文を検索',
            'today-sales'  => '今日の販売統計を表示',
            'order-trend'  => '最近の注文トレンドを表示',
            'ship-order'   => '注文を発送済みとしてマーク',
        ],
        'customers' => [
            'customer-profile'         => '顧客プロフィールを検索',
            'top-customers'            => 'トップ顧客を表示',
            'recent-customer-behavior' => '最近の購入行動を表示',
            'refund-request'           => '返金リクエストを処理',
        ],
    ],

    'history' => [
        'clear_all'       => 'すべての履歴を消去',
        'clearing'        => '消去中...',
        'empty'           => '会話履歴がありません',
        'confirm_title'   => 'アクションを確認',
        'confirm_message' => 'すべての会話履歴を消去しますか？元に戻せません。',
        'clear_failed'    => '履歴の消去に失敗',
        'clear_retry'     => '履歴の消去に失敗しました。もう一度お試しください。',
    ],

    'settings' => [
        'response_style'      => '応答スタイル',
        'response_style_desc' => 'アカウントの応答の長さと詳細に影響します。基盤となるモデルには影響しません。',
        'concise'             => '簡潔',
        'concise_desc'        => '要点を優先、迅速な応答',
        'balanced'            => 'バランス',
        'balanced_desc'       => '明確で完全、効率的',
        'detailed'            => '詳細',
        'detailed_desc'       => '例を含む拡張応答',
        'saved'               => '保存済み',
        'save_failed'         => '保存に失敗',
    ],

    'tools' => [
        'empty' => 'まだ登録されたツールはありません',
    ],

    'confirmation' => [
        'title'                 => '確認待ちのアクション',
        'subtitle'              => '実行前に以下のアクションを確認してください',
        'default_message'       => 'このアクションは確認が必要です。',
        'confirm_execute'       => '確認',
        'pending_write'         => '書き込み待ち',
        'write_summary'         => '書き込む最終コンテンツを確認してください。',
        'value_label'           => '最適化されたコンテンツ',
        'candidates_label'      => '候補 (1つ選択)',
        'manual_input_label'    => '手動入力 (推奨)',
        'manual_placeholder'    => '書き込む最終コンテンツを入力',
        'no_candidates'         => '候補がありません',
        'form_title'            => '詳細を入力',
        'apply_to_product'      => '商品に適用',
        'cancel_this'           => 'このアクションをキャンセル',
        'confirm_write_product' => '商品に書き込む前に確認',
    ],

    'errors' => [
        'request_timeout'                => 'リクエストがタイムアウトしました。もう一度お試しください。',
        'request_failed'                 => 'リクエストに失敗: :message',
        'network_failed'                 => 'ネットワークエラーです。もう一度お試しください。',
        'stream_unavailable'             => 'ストリーミングが利用できません。もう一度お試しください。',
        'generic_failed'                 => '申し訳ありません、リクエストの処理中にエラーが発生しました。',
        'operation_failed'               => '操作に失敗しました。もう一度お試しください。',
        'no_data_found'                  => 'データが見つかりません。',
        'form_config_missing'            => 'フォーム設定が不足しています。作成を再開してください。',
        'product_name_required'          => '商品名を入力してください。',
        'required_fields_missing'        => '必須フィールドをすべて入力してください。',
        'write_config_missing'           => '書き込み設定が不足しています。最適化結果を再生成してもう一度お試しください。',
        'product_id_missing'             => '商品IDが不足しています。最適化結果を再生成してもう一度お試しください。',
        'write_content_required'         => '候補を選択するか、手動でコンテンツを入力してください。',
        'history_scene_mismatch'         => 'この会話は他のシーンに属しており、ここでは復元できません。',
        'history_not_found'              => '会話が見つからないか削除されました。',
        'history_forbidden'              => 'この会話へのアクセス権限がありません。',
        'history_unauthenticated'        => 'セッションが期限切れです。ページを更新してもう一度お試しください。',
        'history_load_failed'            => '会話履歴の読み込みに失敗しました。もう一度お試しください。',
        'history_unknown_scene'          => 'この会話のシーンを特定できません。',
        'history_invalid_format'         => '無効な会話データ形式です。もう一度お試しください。',
        'load_scene_config_failed'       => 'シーン設定の読み込みに失敗',
        'load_history_failed'            => '履歴の読み込みに失敗',
        'load_tools_failed'              => 'ツールの読み込みに失敗',
        'load_settings_failed'           => '設定の読み込みに失敗',
        'save_settings_failed'           => '設定のサーバーへの保存に失敗',
        'confirmation_pending_snippet'   => '書き込み操作が確認待ちです',
        'confirmation_not_found_snippet' => '有効な確認アクションが見つかりません',
        'confirmation_expired_snippet'   => '確認期限が切れました',
        'confirmation_retry_snippet'     => '新しいリクエストを開始してください',
    ],

    'empty' => [
        'raw_content'       => 'オリジナルコンテンツなし',
        'rich_text_hint'    => 'オリジナルコンテンツは主にリッチテキストと画像で構成されています',
        'rich_text_badge'   => 'リッチテキスト',
        'image_count'       => ':count枚の画像',
        'view_raw_html'     => '生HTMLを表示',
        'image_unavailable' => '画像が利用できません',
        'image_load_failed' => '画像の読み込みに失敗',
        'no_content'        => 'コンテンツなし',
        'address_fallback'  => '住所 :index',
    ],

    'forms' => [
        'product_create' => [
            'title'   => '商品を作成',
            'summary' => '商品の詳細を入力して送信して作成します。',
            'submit'  => '商品を作成',
            'fields'  => [
                'name'        => '商品名',
                'description' => '説明',
                'price'       => '価格',
                'quantity'    => '在庫数量',
                'active'      => '即時掲載',
            ],
            'placeholders' => [
                'name'        => '商品名を入力',
                'description' => 'オプション',
            ],
            'suffix' => [
                'price'    => 'CNY',
                'quantity' => '個',
            ],
        ],
    ],

    'insight' => [
        'unavailable'       => '今週のコンバージョンデータは利用できません。',
        'no_data'           => '今週のコンバージョンデータがありません。',
        'rate_prefix'       => '今週のコンバージョンレートは',
        'no_previous'       => '、前週のデータがありません。',
        'flat_prefix'       => 'コンバージョンレートは前週と比較して横ばいで',
        'flat_suffix'       => 'です。続けてください！',
        'up_prefix'         => 'コンバージョンレートは前週と比較して',
        'up_suffix'         => '上昇しました。よくできました！',
        'down_prefix'       => 'コンバージョンレートは前週と比較して',
        'down_suffix'       => '下降しました。ファネルの最適化を検討してください。',
    ],
];
