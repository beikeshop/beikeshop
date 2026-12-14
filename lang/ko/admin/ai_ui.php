<?php

/**
 * AI Chat widget UI copy (admin.ai.ui.*)
 *
 * 插件扩展：plugins/{PluginCode}/Lang/{locale}/admin/ai_ui.php
 *          或在 plugins/.../admin/ai.php 中返回 ['ui' => [...]]。
 */

return [
    'common' => [
        'home'        => '홈',
        'yes'         => '예',
        'no'          => '아니오',
        'copy'        => '복사',
        'confirm'     => '확인',
        'cancel'      => '취소',
        'loading'     => '로딩 중...',
        'processing'  => '처리 중...',
        'field'       => '필드',
        'result'      => '결과',
        'action'      => '행동',
        'empty_dash'  => '-',
        'no_data'     => '데이터 없음',
        'confirmed'   => '확인됨',
        'cancelled'   => '취소됨',
        'submit'      => '제출',
        'no_desc'     => '설명 없음',
        'optional'    => '선택 사항',
    ],

    'aria' => [
        'drawer'           => 'AI 어시스턴트',
        'show_menu'        => '메뉴 표시',
        'hide_menu'        => '메뉴 숨기기',
        'new_chat'         => '새 채팅',
        'close'            => '닫기',
        'close_preview'    => '미리보기 닫기',
        'open_assistant'   => ':name 열기',
        'assistant_suffix' => '스마트 어시스턴트',
        'new_messages'     => '새 메시지',
    ],

    'navigation' => [
        'groups' => [
            'feature' => '기능',
            'system'  => '시스템',
        ],
        'dashboard' => [
            'title'       => '홈',
            'description' => 'AI 작업 공간',
        ],
        'chat' => [
            'title'       => '새 채팅',
            'description' => '빠르게 새 대화 시작',
        ],
        'orders' => [
            'title'       => '주문',
            'description' => '장바구니 및 주문 관리',
        ],
        'customers' => [
            'title'       => '고객 인사이트',
            'description' => '고객 검색 및 애프터 서비스',
        ],
        'products' => [
            'title'       => '제품',
            'description' => '제품 관리 및 재고',
        ],
        'tools' => [
            'title'       => '도구',
            'description' => '사용 가능한 모든 도구 보기',
        ],
        'history' => [
            'title'       => '히스토리',
            'description' => '과거 대화 보기',
        ],
        'settings' => [
            'title'       => '설정',
            'description' => 'AI 어시스턴트 기본 설정',
        ],
    ],

    'scenes' => [
        'dashboard' => [
            'title'   => '홈',
            'welcome' => '안녕하세요! 저는 Beike AI 어시스턴트입니다. 주문, 고객, 제품에 대한 도움을 드릴 수 있습니다. 무엇을 도와드릴까요?',
        ],
        'chat' => [
            'title'   => '새 채팅',
            'welcome' => '안녕하세요! 무엇을 도와드릴까요? 예: 주문 상태, 고객 검색, 제품 업데이트 등',
        ],
        'orders' => [
            'title'   => '주문',
            'welcome' => '안녕하세요! 저는 주문 어시스턴트입니다. 주문 검색, 상태 업데이트, 진행 상황 추적이 가능합니다. 어떤 주문을 처리할까요?',
        ],
        'customers' => [
            'title'   => '고객 인사이트',
            'welcome' => '안녕하세요! 저는 고객 어시스턴트입니다. 프로필 검색, 애프터 서비스, 환불 처리가 가능합니다. 어떤 고객을 처리할까요?',
        ],
        'products' => [
            'title'   => '제품',
            'welcome' => '안녕하세요! 저는 제품 어시스턴트입니다. 제품 검색, 생성, 업데이트, 재고 확인이 가능합니다. 어떤 제품을 처리할까요?',
        ],
        'default_welcome'     => '안녕하세요! 무엇을 도와드릴까요?',
        'default_ready_title' => 'AI 어시스턴트 준비 완료',
        'default_ready_hint'  => '질문을 입력하거나 아래 빠른 작업을 선택하세요',
    ],

    'agents' => [
        'admin'            => '스마트 어시스턴트',
        'order-analysis'   => '주문 분석',
        'customer-insight' => '고객 인사이트',
        'product-catalog'  => '제품 카탈로그',
    ],

    'dashboard' => [
        'welcome_title'      => '오늘 무엇을<br><span class="highlight">도와드릴까요?</span>',
        'welcome_subtitle'   => '주문, 고객 인사이트, 제품 확인 - 모두 자연스러운 대화로 가능합니다.',
        'search_placeholder' => '당신의 상점에 대해 무엇이든 질문해보세요...',
        'insight_label'      => '인사이트',
        'cards'              => [
            'orders_process' => [
                'title'  => '주문 처리',
                'desc'   => '오늘 보류 중인 주문 보기',
                'prompt' => '오늘 보류 중인 주문 표시',
            ],
            'orders_analysis' => [
                'title'  => '주문 분석',
                'desc'   => '지난 7일 주문 추세 보기',
                'prompt' => '지난 7일 주문 추세 분석',
            ],
            'customers' => [
                'title'  => '고객 인사이트',
                'desc'   => '최근 추가된 고객 보기',
                'prompt' => '최근 추가된 고객 표시',
            ],
            'products' => [
                'title'  => '제품 확인',
                'desc'   => '재고가 적은 제품 보기',
                'prompt' => '재고가 적은 제품 표시',
            ],
        ],
    ],

    'chat' => [
        'input_placeholder'         => '질문을 입력하세요... (Shift+Enter로 줄 바꿈)',
        'quick_prompts_label'       => '이런 식으로 질문할 수 있습니다',
        'pending_confirmation_hint' => '보류 중인 확인이 있습니다. 위 버튼을 사용하거나 confirm/cancel을 입력하세요.',
    ],

    'quick_prompts' => [
        'chat' => [
            'sales-overview'      => '오늘 판매 데이터 표시',
            'inventory-overview'  => '재고 부족 알림 표시',
            'customer-overview'   => '고객 행동 분석',
            'product-overview'    => '베스트셀러 제품 표시',
        ],
        'products' => [
            'product-detail'           => '제품 검색',
            'best-selling-products'    => '베스트셀러 제품 표시',
            'inventory-alert-products' => '재고 부족 제품 표시',
            'optimize-product-copy'    => '제품 제목 및 판매 포인트 최적화',
        ],
        'orders' => [
            'order-detail' => '주문 검색',
            'today-sales'  => '오늘 판매 통계 표시',
            'order-trend'  => '최근 주문 추세 표시',
            'ship-order'   => '주문을 배송 완료로 표시',
        ],
        'customers' => [
            'customer-profile'         => '고객 프로필 검색',
            'top-customers'            => '최상위 고객 표시',
            'recent-customer-behavior' => '최근 구매 행동 표시',
            'refund-request'           => '환불 요청 처리',
        ],
    ],

    'history' => [
        'clear_all'       => '모든 히스토리 지우기',
        'clearing'        => '지우는 중...',
        'empty'           => '아직 대화 히스토리가 없습니다',
        'confirm_title'   => '행동 확인',
        'confirm_message' => '모든 대화 히스토리를 지우시겠습니까? 되돌릴 수 없습니다.',
        'clear_failed'    => '히스토리 지우기 실패',
        'clear_retry'     => '히스토리 지우기 실패. 다시 시도해주세요.',
    ],

    'settings' => [
        'response_style'      => '응답 스타일',
        'response_style_desc' => '귀하의 계정에 대한 응답 길이와 세부 정보에 영향을 미칩니다. 기본 모델에는 영향을 미치지 않습니다.',
        'concise'             => '간결',
        'concise_desc'        => '핵심 포인트 우선, 빠른 응답',
        'balanced'            => '균형',
        'balanced_desc'       => '명확하고 완전, 효율적',
        'detailed'            => '상세',
        'detailed_desc'       => '예시가 포함된 확장 응답',
        'saved'               => '저장됨',
        'save_failed'         => '저장 실패',
    ],

    'tools' => [
        'empty' => '아직 등록된 도구가 없습니다',
    ],

    'confirmation' => [
        'title'                 => '확인 대기 중인 행동',
        'subtitle'              => '실행하기 전에 아래 행동을 확인하세요',
        'default_message'       => '이 행동은 확인이 필요합니다.',
        'confirm_execute'       => '확인',
        'pending_write'         => '쓰기 대기',
        'write_summary'         => '쓸 최종 내용을 확인하세요.',
        'value_label'           => '최적화된 콘텐츠',
        'candidates_label'      => '후보 (하나 선택)',
        'manual_input_label'    => '수동 입력 (권장)',
        'manual_placeholder'    => '쓸 최종 내용 입력',
        'no_candidates'         => '사용 가능한 후보가 없습니다',
        'form_title'            => '세부 정보 입력',
        'apply_to_product'      => '제품에 적용',
        'cancel_this'           => '이 행동 취소',
        'confirm_write_product' => '제품에 쓰기 전 확인',
    ],

    'errors' => [
        'request_timeout'                => '요청이 시간 초과되었습니다. 다시 시도해주세요.',
        'request_failed'                 => '요청 실패: :message',
        'network_failed'                 => '네트워크 오류. 다시 시도해주세요.',
        'stream_unavailable'             => '스트리밍을 사용할 수 없습니다. 다시 시도해주세요.',
        'generic_failed'                 => '죄송합니다, 요청을 처리하는 동안 오류가 발생했습니다.',
        'operation_failed'               => '작업 실패. 다시 시도해주세요.',
        'no_data_found'                  => '데이터를 찾을 수 없습니다.',
        'form_config_missing'            => '양식 구성이 누락되었습니다. 생성을 다시 시작하세요.',
        'product_name_required'          => '제품 이름을 입력하세요.',
        'required_fields_missing'        => '모든 필수 필드를 채워주세요.',
        'write_config_missing'           => '쓰기 구성이 누락되었습니다. 최적화 결과를 다시 생성하고 다시 시도하세요.',
        'product_id_missing'             => '제품 ID가 누락되었습니다. 최적화 결과를 다시 생성하고 다시 시도하세요.',
        'write_content_required'         => '먼저 후보를 선택하거나 수동으로 콘텐츠를 입력하세요.',
        'history_scene_mismatch'         => '이 대화는 다른 장면에 속하며 여기에서 복원할 수 없습니다.',
        'history_not_found'              => '대화를 찾을 수 없거나 삭제되었습니다.',
        'history_forbidden'              => '이 대화에 대한 액세스 권한이 없습니다.',
        'history_unauthenticated'        => '세션이 만료되었습니다. 페이지를 새로 고치고 다시 시도하세요.',
        'history_load_failed'            => '대화 히스토리를 로드하지 못했습니다. 다시 시도해주세요.',
        'history_unknown_scene'          => '이 대화에 대한 장면을 식별할 수 없습니다.',
        'history_invalid_format'         => '잘못된 대화 데이터 형식입니다. 다시 시도해주세요.',
        'load_scene_config_failed'       => '장면 구성 로드 실패',
        'load_history_failed'            => '히스토리 로드 실패',
        'load_tools_failed'              => '도구 로드 실패',
        'load_settings_failed'           => '설정 로드 실패',
        'save_settings_failed'           => '서버에 설정 저장 실패',
        'confirmation_pending_snippet'   => '쓰기 작업이 확인 대기 중입니다',
        'confirmation_not_found_snippet' => '유효한 확인 작업을 찾을 수 없습니다',
        'confirmation_expired_snippet'   => '확인이 만료되었습니다',
        'confirmation_retry_snippet'     => '새 요청을 시작하세요',
    ],

    'empty' => [
        'raw_content'       => '원본 콘텐츠 없음',
        'rich_text_hint'    => '원본 콘텐츠는 주로 서식이 있는 텍스트와 이미지로 구성됩니다',
        'rich_text_badge'   => '서식이 있는 텍스트',
        'image_count'       => ':count개 이미지',
        'view_raw_html'     => '원시 HTML 보기',
        'image_unavailable' => '이미지를 사용할 수 없습니다',
        'image_load_failed' => '이미지 로드 실패',
        'no_content'        => '콘텐츠 없음',
        'address_fallback'  => '주소 :index',
    ],

    'forms' => [
        'product_create' => [
            'title'   => '제품 생성',
            'summary' => '제품 세부 정보를 입력하고 제출하여 생성합니다.',
            'submit'  => '제품 생성',
            'fields'  => [
                'name'        => '제품 이름',
                'description' => '설명',
                'price'       => '가격',
                'quantity'    => '재고 수량',
                'active'      => '즉시 목록에 올리기',
            ],
            'placeholders' => [
                'name'        => '제품 이름 입력',
                'description' => '선택 사항',
            ],
            'suffix' => [
                'price'    => 'CNY',
                'quantity' => '개',
            ],
        ],
    ],

    'insight' => [
        'unavailable'       => '이번 주 전환 데이터를 사용할 수 없습니다.',
        'no_data'           => '이번 주 전환 데이터가 없습니다.',
        'rate_prefix'       => '이번 주 전환율은',
        'no_previous'       => '이며, 비교할 이전 주가 없습니다.',
        'flat_prefix'       => '전환율이 주간 변동 없이 안정적입니다',
        'flat_suffix'       => '. 계속하세요!',
        'up_prefix'         => '전환율이',
        'up_suffix'         => '증가했습니다. 잘 했어요!',
        'down_prefix'       => '전환율이',
        'down_suffix'       => '감소했습니다. 퍼널 최적화를 고려해보세요.',
    ],
];
