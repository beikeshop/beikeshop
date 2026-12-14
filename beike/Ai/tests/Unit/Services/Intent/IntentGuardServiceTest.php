<?php

namespace Beike\Ai\tests\Unit\Services\Intent;

use Beike\Ai\Services\Intent\IntentGuardService;
use Beike\Ai\Services\Intent\IntentResult;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

class IntentGuardServiceTest extends TestCase
{
    private ?\Illuminate\Contracts\Container\Container $previousContainer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $app                     = new Container;
        Container::setInstance($app);
        $app->instance('config', new Repository([
            'ai' => [
                'tool_flow' => [
                    'tools' => [
                        'product_update'       => ['operation' => 'update'],
                        'product_delete'       => ['operation' => 'delete'],
                        'product_create'       => ['operation' => 'create'],
                        'product_optimization' => ['operation' => 'optimize'],
                        'order_status_update'  => ['operation' => 'update'],
                        'customer_update'      => ['operation' => 'update'],
                        'customer_delete'      => ['operation' => 'delete'],
                        'customer_wishlist'    => ['operation' => 'read'],
                        'refund_process'       => ['operation' => 'update'],
                    ],
                    'operation_confirmation' => [
                        'update'   => true,
                        'delete'   => true,
                        'create'   => true,
                        'optimize' => true,
                    ],
                ],
                'intent_guard' => [
                    'numeric_routes' => [
                        'product-catalog' => [
                            'tool'    => 'product_detail',
                            'param'   => 'product_id',
                            'context' => 'product',
                        ],
                        'admin' => [
                            'tool'    => 'product_detail',
                            'param'   => 'product_id',
                            'context' => 'product',
                        ],
                        'order-analysis' => [
                            'tool'  => 'order_query',
                            'param' => 'order_id',
                        ],
                        'customer-insight' => [
                            'tool'  => 'customer_query',
                            'param' => 'customer_id',
                        ],
                        'articles' => [
                            'tool'              => 'articles.list',
                            'param'             => 'page_id',
                            'context_overrides' => [
                                [
                                    'when_history_contains' => ['修改', '更新', '编辑'],
                                    'when_message_numeric'  => true,
                                    'tool'                  => 'articles.update',
                                    'param'                 => 'page_id',
                                ],
                                [
                                    'when_history_contains' => ['修改', '更新', '编辑'],
                                    'when_message_in'       => ['继续'],
                                    'id_from_history'       => true,
                                    'tool'                  => 'articles.update',
                                    'param'                 => 'page_id',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]));
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);
        parent::tearDown();
    }

    public function test_低库存列表查询强制走商品分析工具(): void
    {
        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $history = [
            ['role' => 'user', 'content' => '查询id=58的商品详情'],
            ['role' => 'assistant', 'content' => '这里是商品详情'],
        ];

        $result      = $this->applyGuard($intentResult, '查询库存不足的商品', $history, 'product-catalog');
        $resultArray = $result->toArray();

        $this->assertSame('product_analytics', $resultArray['tool_name']);
        $this->assertSame('low_stock', $resultArray['parameters']['metric'] ?? null);
    }

    public function test_热销排行查询强制走商品分析工具(): void
    {
        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result      = $this->applyGuard($intentResult, '看热销商品排行', [], 'product-catalog');
        $resultArray = $result->toArray();

        $this->assertSame('product_analytics', $resultArray['tool_name']);
        $this->assertSame('best_sellers', $resultArray['parameters']['metric'] ?? null);
    }

    public function test_字段短句会从历史继承商品id并强制走详情工具(): void
    {

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $history = [
            ['role' => 'user', 'content' => '查询id=58的商品详情'],
            ['role' => 'assistant', 'content' => '这里是商品详情'],
        ];

        $result      = $this->applyGuard($intentResult, '商品描述', $history, null);
        $resultArray = $result->toArray();

        $this->assertSame('product_detail', $resultArray['tool_name']);
        $this->assertSame('description', $resultArray['parameters']['fields'] ?? null);
        $this->assertSame(58, $resultArray['parameters']['product_id'] ?? null);
    }

    public function test_纯数字输入会默认按商品id查询详情(): void
    {
        $scene = 'product-catalog';

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result      = $this->applyGuard($intentResult, '58', [], $scene);
        $resultArray = $result->toArray();

        $this->assertSame('product_detail', $resultArray['tool_name']);
        $this->assertSame(58, $resultArray['parameters']['product_id'] ?? null);
    }

    public function test_文章场景纯数字输入按文章id查询(): void
    {
        $scene = 'articles';

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result      = $this->applyGuard($intentResult, '28', [], $scene);
        $resultArray = $result->toArray();

        $this->assertSame('articles.list', $resultArray['tool_name']);
        $this->assertSame(28, $resultArray['parameters']['page_id'] ?? null);
    }

    public function test_文章修改上下文纯数字输入路由到更新工具(): void
    {
        $scene = 'articles';

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $history = [
            ['role' => 'user', 'content' => '修改某篇文章'],
            ['role' => 'assistant', 'content' => '请告诉我文章 ID（例如 id=25）以及要更新的内容'],
        ];

        $result      = $this->applyGuard($intentResult, '28', $history, $scene);
        $resultArray = $result->toArray();

        $this->assertSame('articles.update', $resultArray['tool_name']);
        $this->assertSame(28, $resultArray['parameters']['page_id'] ?? null);
    }

    public function test_文章修改上下文继续输入路由到更新工具(): void
    {
        $scene = 'articles';

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $history = [
            ['role' => 'user', 'content' => '修改某篇文章'],
            ['role' => 'assistant', 'content' => '已确认存在文章 ID 为 28 的文章。请提供要更新的字段'],
        ];

        $result      = $this->applyGuard($intentResult, '继续', $history, $scene);
        $resultArray = $result->toArray();

        $this->assertSame('articles.update', $resultArray['tool_name']);
        $this->assertSame(28, $resultArray['parameters']['page_id'] ?? null);
    }

    public function test_未配置场景纯数字输入不强制路由(): void
    {
        $scene = 'supervisor';

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result      = $this->applyGuard($intentResult, '28', [], $scene);
        $resultArray = $result->toArray();

        $this->assertNull($resultArray['tool_name']);
    }

    public function test_优化缺id后纯数字回复应继续走商品优化工具(): void
    {
        $scene = 'product-catalog';

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $history = [
            ['role' => 'user', 'content' => '优化商品标题和卖点'],
            ['role' => 'assistant', 'content' => '商品ID不能为空'],
        ];

        $result      = $this->applyGuard($intentResult, '4', $history, $scene);
        $resultArray = $result->toArray();

        $this->assertSame('product_optimization', $resultArray['tool_name']);
        $this->assertSame(4, $resultArray['parameters']['product_id'] ?? null);
        $this->assertSame('title', $resultArray['parameters']['optimize_field'] ?? null);
        $this->assertSame(['title', 'description'], $resultArray['parameters']['optimize_fields'] ?? null);
        $this->assertFalse($resultArray['parameters']['apply'] ?? true);
    }

    public function test_商品详情带商品id会强制走详情工具(): void
    {

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result      = $this->applyGuard($intentResult, '4 商品详情', [], null);
        $resultArray = $result->toArray();

        $this->assertSame('product_detail', $resultArray['tool_name']);
        $this->assertSame(4, $resultArray['parameters']['product_id'] ?? null);
        $this->assertTrue($result->isHighConfidence());
    }

    public function test_订单场景纯数字输入按订单id查询(): void
    {
        $scene = 'order-analysis';

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result      = $this->applyGuard($intentResult, '94', [], $scene);
        $resultArray = $result->toArray();

        $this->assertSame('order_query', $resultArray['tool_name']);
        $this->assertSame(94, $resultArray['parameters']['order_id'] ?? null);
    }

    public function test_订单号改为已支付会强制路由状态更新工具(): void
    {
        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result = $this->applyGuard(
            $intentResult,
            '把这个订单2026052335395改为已支付',
            [],
            'order-analysis'
        );
        $resultArray = $result->toArray();

        $this->assertSame('order_status_update', $resultArray['tool_name']);
        $this->assertSame('2026052335395', $resultArray['parameters']['order_number'] ?? null);
        $this->assertSame('paid', $resultArray['parameters']['status'] ?? null);
    }

    public function test_跟进短句改为已取消会从历史继承订单id(): void
    {
        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $history = [
            ['role' => 'user', 'content' => '把这个订单2026052335395改为已支付'],
            ['role' => 'assistant', 'content' => '已确认更新订单 #60 的状态为「已支付」。'],
        ];

        $result      = $this->applyGuard($intentResult, '改为已取消', $history, 'order-analysis');
        $resultArray = $result->toArray();

        $this->assertSame('order_status_update', $resultArray['tool_name']);
        $this->assertSame('cancelled', $resultArray['parameters']['status'] ?? null);
        $this->assertSame(60, $resultArray['parameters']['order_id'] ?? null);
    }

    public function test_查询订单详情不会误路由为状态更新(): void
    {
        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result = $this->applyGuard(
            $intentResult,
            '查询订单2026052335395的详情',
            [],
            'order-analysis'
        );
        $resultArray = $result->toArray();

        $this->assertNotSame('order_status_update', $resultArray['tool_name'] ?? null);
    }

    public function test_客户场景纯数字输入按客户id查询(): void
    {
        $scene = 'customer-insight';

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result      = $this->applyGuard($intentResult, '12', [], $scene);
        $resultArray = $result->toArray();

        $this->assertSame('customer_query', $resultArray['tool_name']);
        $this->assertSame(12, $resultArray['parameters']['customer_id'] ?? null);
    }

    public function test_优化标题请求会优先路由到优化工具(): void
    {

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.35,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result      = $this->applyGuard($intentResult, '优化id=57的商品标题', [], null);
        $resultArray = $result->toArray();

        $this->assertSame('product_optimization', $resultArray['tool_name']);
        $this->assertSame(57, $resultArray['parameters']['product_id'] ?? null);
        $this->assertSame('title', $resultArray['parameters']['optimize_field'] ?? null);
        $this->assertFalse((bool) ($resultArray['parameters']['apply'] ?? true));
    }

    public function test_优化意图即使原始结果是详情工具也会被纠正到优化工具(): void
    {

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.88,
            parameters: ['product_id' => 77, 'fields' => 'name'],
            reasoning: '误判为详情',
            toolName: 'product_detail',
        );

        $result      = $this->applyGuard($intentResult, '优化77 商品标题', [], null);
        $resultArray = $result->toArray();

        $this->assertSame('product_optimization', $resultArray['tool_name']);
        $this->assertSame(77, $resultArray['parameters']['product_id'] ?? null);
        $this->assertSame('title', $resultArray['parameters']['optimize_field'] ?? null);
        $this->assertFalse((bool) ($resultArray['parameters']['apply'] ?? true));
    }

    public function test_写语义且缺少tool_name时会按配置兜底路由(): void
    {

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.20,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result      = $this->applyGuard($intentResult, '下架id=57的商品', [], null);
        $resultArray = $result->toArray();

        $this->assertSame('product_update', $resultArray['tool_name']);
        $this->assertSame(57, $resultArray['parameters']['product_id'] ?? null);
        $this->assertFalse($resultArray['parameters']['active'] ?? true);
    }

    public function test_删除商品意图会路由到删除工具(): void
    {

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.20,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result      = $this->applyGuard($intentResult, '50 删除', [], null);
        $resultArray = $result->toArray();

        $this->assertSame('product_delete', $resultArray['tool_name']);
        $this->assertSame(50, $resultArray['parameters']['product_id'] ?? null);
    }

    public function test_删除商品带商品关键词也会路由到删除工具(): void
    {

        $intentResult = new IntentResult(
            intent: 'product_delete',
            confidence: 0.90,
            parameters: [],
            reasoning: 'fallback_rule',
            toolName: 'product_delete',
        );

        $result      = $this->applyGuard($intentResult, '删除 50商品', [], null);
        $resultArray = $result->toArray();

        $this->assertSame('product_delete', $resultArray['tool_name']);
        $this->assertSame(50, $resultArray['parameters']['product_id'] ?? null);
    }

    public function test_仅修改字段名但没有新值时不强制路由更新工具(): void
    {

        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.20,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $result      = $this->applyGuard($intentResult, '修改id=57的商品标题', [], null);
        $resultArray = $result->toArray();

        $this->assertNull($resultArray['tool_name']);
    }

    public function test_价格跟进短句会从助手历史继承商品id而非价格数字(): void
    {
        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.20,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $history = [
            ['role' => 'user', 'content' => '查询商品58的详情'],
            ['role' => 'assistant', 'content' => '已确认写入：商品 #58 的价格已更新。'],
        ];

        $result      = $this->applyGuard($intentResult, '价格改成 199', $history, null);
        $resultArray = $result->toArray();

        $this->assertSame('product_update', $resultArray['tool_name']);
        $this->assertSame(58, $resultArray['parameters']['product_id'] ?? null);
        $this->assertSame(199.0, $resultArray['parameters']['price'] ?? null);
    }

    public function test_客户跟进短句会从历史继承客户id(): void
    {
        $intentResult = new IntentResult(
            intent: 'general',
            confidence: 0.20,
            parameters: [],
            reasoning: 'test',
            toolName: null,
        );

        $history = [
            ['role' => 'user', 'content' => '查看客户12的详情'],
            ['role' => 'assistant', 'content' => '客户 #12 的信息如下'],
        ];

        $result      = $this->applyGuard($intentResult, '邮箱改成 test@example.com', $history, 'customer-insight');
        $resultArray = $result->toArray();

        $this->assertSame('customer_update', $resultArray['tool_name']);
        $this->assertSame(12, $resultArray['parameters']['customer_id'] ?? null);
        $this->assertSame('test@example.com', $resultArray['parameters']['email'] ?? null);
    }

    public function test_detect_substantive_write_intent识别订单状态更新(): void
    {
        $result = $this->guard()->detectSubstantiveWriteIntent('改为已取消', [
            ['role' => 'assistant', 'content' => '已确认更新订单 #60 的状态为「已支付」。'],
        ], 'order-analysis');

        $this->assertNotNull($result);
        $this->assertSame('order_status_update', $result->toolName);
    }

    private function guard(): IntentGuardService
    {
        return new IntentGuardService;
    }

    private function applyGuard(
        IntentResult $intentResult,
        string $message,
        array $history,
        ?string $scene = null
    ): IntentResult {
        return $this->guard()->applyToolGuard($intentResult, $message, $history, $scene);
    }
}
