<?php

/**
 * AI Chat widget UI copy (admin.ai.ui.*)
 *
 * Plugin extensions: plugins/{PluginCode}/Lang/{locale}/admin/ai_ui.php
 *                 or ['ui' => [...]] inside plugins/.../admin/ai.php.
 */

return [
    'common' => [
        'home'        => 'Home',
        'yes'         => 'Yes',
        'no'          => 'No',
        'copy'        => 'Copy',
        'confirm'     => 'Confirm',
        'cancel'      => 'Cancel',
        'loading'     => 'Loading...',
        'processing'  => 'Processing...',
        'field'       => 'Field',
        'result'      => 'Result',
        'action'      => 'Action',
        'empty_dash'  => '-',
        'no_data'     => 'No data',
        'confirmed'   => 'Confirmed',
        'cancelled'   => 'Cancelled',
        'submit'      => 'Submit',
        'no_desc'     => 'No description',
        'optional'    => 'Optional',
    ],

    'aria' => [
        'drawer'           => 'AI Agent Assistant',
        'show_menu'        => 'Show menu',
        'hide_menu'        => 'Hide menu',
        'new_chat'         => 'New chat',
        'close'            => 'Close',
        'close_preview'    => 'Close preview',
        'open_assistant'   => 'Open :name',
        'assistant_suffix' => 'Smart Assistant',
        'new_messages'     => 'New messages',
    ],

    'navigation' => [
        'groups' => [
            'feature' => 'Features',
            'system'  => 'System',
        ],
        'dashboard' => [
            'title'       => 'Home',
            'description' => 'AI workspace home',
        ],
        'chat' => [
            'title'       => 'New chat',
            'description' => 'Start a new conversation quickly',
        ],
        'orders' => [
            'title'       => 'Orders',
            'description' => 'Cart and order management',
        ],
        'customers' => [
            'title'       => 'Customer insights',
            'description' => 'Customer lookup and after-sales',
        ],
        'products' => [
            'title'       => 'Products',
            'description' => 'Product maintenance and inventory',
        ],
        'tools' => [
            'title'       => 'Tools',
            'description' => 'View all available tools',
        ],
        'history' => [
            'title'       => 'History',
            'description' => 'View past conversations',
        ],
        'settings' => [
            'title'       => 'Settings',
            'description' => 'AI assistant preferences',
        ],
    ],

    'scenes' => [
        'dashboard' => [
            'title'   => 'Home',
            'welcome' => 'Hi! I am the Beike AI assistant. I can help with orders, customers, and products. Tell me what you need.',
        ],
        'chat' => [
            'title'   => 'New chat',
            'welcome' => 'Hi! How can I help? For example: order status, customer lookup, or product updates.',
        ],
        'orders' => [
            'title'   => 'Orders',
            'welcome' => 'Hi! I am your order assistant. I can look up orders, update status, and track progress. Which order should we handle?',
        ],
        'customers' => [
            'title'   => 'Customer insights',
            'welcome' => 'Hi! I am your customer assistant. I can look up profiles and handle after-sales or refunds. Which customer should we handle?',
        ],
        'products' => [
            'title'   => 'Products',
            'welcome' => 'Hi! I am your product assistant. I can search, create, update products and check stock. Which product should we handle?',
        ],
        'default_welcome'     => 'Hi! How can I help you?',
        'default_ready_title' => 'AI assistant is ready',
        'default_ready_hint'  => 'Type your question or pick a quick action below',
    ],

    'agents' => [
        'admin'            => 'Smart assistant',
        'order-analysis'   => 'Order analysis',
        'customer-insight' => 'Customer insights',
        'product-catalog'  => 'Product catalog',
    ],

    'dashboard' => [
        'welcome_title'      => 'What can I help you<br><span class="highlight">with today?</span>',
        'welcome_subtitle'   => 'Orders, customer insights, product checks — all through natural conversation.',
        'search_placeholder' => 'Ask anything about your store...',
        'insight_label'      => 'Insight',
        'cards'              => [
            'orders_process' => [
                'title'  => 'Order handling',
                'desc'   => 'View today\'s pending orders',
                'prompt' => 'Show today\'s pending orders',
            ],
            'orders_analysis' => [
                'title'  => 'Order analysis',
                'desc'   => 'View order trends for the last 7 days',
                'prompt' => 'Analyze order trends for the last 7 days',
            ],
            'customers' => [
                'title'  => 'Customer insights',
                'desc'   => 'View recently added customers',
                'prompt' => 'Show recently added customers',
            ],
            'products' => [
                'title'  => 'Product check',
                'desc'   => 'View low-stock products',
                'prompt' => 'Show low-stock products',
            ],
        ],
    ],

    'chat' => [
        'input_placeholder'         => 'Type your question... (Shift+Enter for newline)',
        'quick_prompts_label'       => 'You can ask like this',
        'pending_confirmation_hint' => 'A pending confirmation exists. Use the buttons above or type confirm/cancel.',
    ],

    'quick_prompts' => [
        'chat' => [
            'sales-overview'      => "Show today's sales data",
            'inventory-overview'  => 'Show low-stock alerts',
            'customer-overview'   => 'Analyze customer behavior',
            'product-overview'    => 'Show best-selling products',
        ],
        'products' => [
            'product-detail'           => 'Look up a product',
            'best-selling-products'    => 'Show best-selling products',
            'inventory-alert-products' => 'Show low-stock products',
            'optimize-product-copy'    => 'Optimize product title and selling points',
        ],
        'orders' => [
            'order-detail' => 'Look up an order',
            'today-sales'  => "Show today's sales stats",
            'order-trend'  => 'Show recent order trends',
            'ship-order'   => 'Mark an order as shipped',
        ],
        'customers' => [
            'customer-profile'         => 'Look up a customer profile',
            'top-customers'            => 'Show top customers',
            'recent-customer-behavior' => 'Show recent purchase behavior',
            'refund-request'           => 'Process a refund request',
        ],
    ],

    'history' => [
        'clear_all'       => 'Clear all history',
        'clearing'        => 'Clearing...',
        'empty'           => 'No conversation history yet',
        'confirm_title'   => 'Confirm action',
        'confirm_message' => 'Clear all conversation history? This cannot be undone.',
        'clear_failed'    => 'Failed to clear history',
        'clear_retry'     => 'Failed to clear history. Please try again.',
    ],

    'settings' => [
        'response_style'      => 'Response style',
        'response_style_desc' => 'Affects answer length and detail for your account only, not the underlying model.',
        'concise'             => 'Concise',
        'concise_desc'        => 'Key points first, quick answers',
        'balanced'            => 'Balanced',
        'balanced_desc'       => 'Clear and complete, efficient',
        'detailed'            => 'Detailed',
        'detailed_desc'       => 'Expanded answers with examples',
        'saved'               => 'Saved',
        'save_failed'         => 'Save failed',
    ],

    'tools' => [
        'empty' => 'No tools are registered yet',
    ],

    'confirmation' => [
        'title'                 => 'Action pending confirmation',
        'subtitle'              => 'Review the action below before executing',
        'default_message'       => 'This action requires confirmation.',
        'confirm_execute'       => 'Confirm',
        'pending_write'         => 'Pending write',
        'write_summary'         => 'Confirm the final content to write.',
        'value_label'           => 'Optimized content',
        'candidates_label'      => 'Candidates (pick one)',
        'manual_input_label'    => 'Manual input (preferred)',
        'manual_placeholder'    => 'Enter the final content to write',
        'no_candidates'         => 'No candidates available',
        'form_title'            => 'Fill in details',
        'apply_to_product'      => 'Apply to product',
        'cancel_this'           => 'Cancel this action',
        'confirm_write_product' => 'Confirm before writing to product',
    ],

    'errors' => [
        'request_timeout'                => 'Request timed out. Please try again.',
        'request_failed'                 => 'Request failed: :message',
        'network_failed'                 => 'Network error. Please try again.',
        'stream_unavailable'             => 'Streaming is unavailable. Please try again.',
        'generic_failed'                 => 'Sorry, something went wrong while processing your request.',
        'operation_failed'               => 'Operation failed. Please try again.',
        'no_data_found'                  => 'No data found.',
        'form_config_missing'            => 'Form configuration is missing. Please start creation again.',
        'product_name_required'          => 'Please enter a product name.',
        'required_fields_missing'        => 'Please fill in all required fields.',
        'write_config_missing'           => 'Write configuration is missing. Regenerate optimization results and try again.',
        'product_id_missing'             => 'Product ID is missing. Regenerate optimization results and try again.',
        'write_content_required'         => 'Select a candidate or enter manual content first.',
        'history_scene_mismatch'         => 'This conversation belongs to another scene and cannot be restored here.',
        'history_not_found'              => 'Conversation not found or deleted.',
        'history_forbidden'              => 'You do not have access to this conversation.',
        'history_unauthenticated'        => 'Session expired. Refresh the page and try again.',
        'history_load_failed'            => 'Failed to load conversation history. Please try again.',
        'history_unknown_scene'          => 'Unable to identify the scene for this conversation.',
        'history_invalid_format'         => 'Invalid conversation data format. Please try again.',
        'load_scene_config_failed'       => 'Failed to load scene configuration',
        'load_history_failed'            => 'Failed to load history',
        'load_tools_failed'              => 'Failed to load tools',
        'load_settings_failed'           => 'Failed to load settings',
        'save_settings_failed'           => 'Failed to save settings to server',
        'confirmation_pending_snippet'   => 'A write operation is pending confirmation',
        'confirmation_not_found_snippet' => 'No valid confirmation action was found',
        'confirmation_expired_snippet'   => 'The confirmation has expired',
        'confirmation_retry_snippet'     => 'Please start a new request',
    ],

    'empty' => [
        'raw_content'       => 'No original content',
        'rich_text_hint'    => 'Original content is mostly rich text and images',
        'rich_text_badge'   => 'Rich text',
        'image_count'       => ':count image(s)',
        'view_raw_html'     => 'View raw HTML',
        'image_unavailable' => 'Image unavailable',
        'image_load_failed' => 'Image failed to load',
        'no_content'        => 'No content',
        'address_fallback'  => 'Address :index',
    ],

    'forms' => [
        'product_create' => [
            'title'   => 'Create Product',
            'summary' => 'Fill in the product details and submit to create.',
            'submit'  => 'Create Product',
            'fields'  => [
                'name'        => 'Product Name',
                'description' => 'Description',
                'price'       => 'Price',
                'quantity'    => 'Stock Quantity',
                'active'      => 'List immediately',
            ],
            'placeholders' => [
                'name'        => 'Enter product name',
                'description' => 'Optional',
            ],
            'suffix' => [
                'price'    => 'CNY',
                'quantity' => 'pcs',
            ],
        ],
    ],

    'insight' => [
        'unavailable'       => 'Conversion data for this week is unavailable.',
        'no_data'           => 'No conversion data for this week.',
        'rate_prefix'       => 'Conversion rate this week is',
        'no_previous'       => ', with no prior week to compare.',
        'flat_prefix'       => 'Your conversion rate is flat week over week at',
        'flat_suffix'       => '. Keep it up!',
        'up_prefix'         => 'Your conversion rate is up',
        'up_suffix'         => ' vs last week. Nice work!',
        'down_prefix'       => 'Your conversion rate is down',
        'down_suffix'       => ' vs last week. Consider optimizing your funnel.',
    ],
];
