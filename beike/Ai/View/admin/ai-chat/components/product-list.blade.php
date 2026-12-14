{{--
  Product List Component for AI Chat
  用于在 AI 聊天中显示商品列表

  Usage:
  @include('ai::admin.ai-chat.components.product-list', [
      'products' => $products,
      'total' => $total,
      'page' => $page,
      'perPage' => $perPage,
      'lastPage' => $lastPage,
  ])
--}}

@php
    $products = $products ?? [];
    $total = (int) ($total ?? count($products));
    $page = max(1, (int) ($page ?? 1));
    $perPage = max(1, (int) ($perPage ?? 20));
    $lastPage = max(1, (int) ($lastPage ?? 1));
    $listQuery = $listQuery ?? ['limit' => $perPage];
    $listTool = $listTool ?? 'product_list';
    $listEyebrow = $listEyebrow ?? '商品';
    $listTitle = $listTitle ?? '商品列表';
@endphp

@if (count($products) > 0)
    <div
        class="ai-product-list"
        data-list-tool="{{ $listTool }}"
        data-list-query="{{ e(json_encode($listQuery, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) }}"
    >
        <div class="ai-product-list-header">
            <div class="ai-product-list-title-group">
                <span class="ai-product-list-eyebrow">{{ $listEyebrow }}</span>
                <span class="ai-product-list-title">{{ $listTitle }}</span>
            </div>
            <span class="ai-product-list-count">共 {{ $total }} 件商品</span>
        </div>

        <div class="ai-product-grid">
            @foreach ($products as $product)
                @include('ai::admin.ai-chat.components.product-card', ['product' => $product, 'compact' => true])
            @endforeach
        </div>

        @if ($lastPage > 1)
            <div class="ai-product-list-footer">
                <span class="ai-product-list-page">第 {{ $page }} / {{ $lastPage }} 页</span>
                @if ($page > 1)
                    <button
                        type="button"
                        class="ai-product-list-btn"
                        data-page="{{ $page - 1 }}"
                        aria-label="上一页"
                        onclick="if(window.aiAgentDrawerInstance){window.aiAgentDrawerInstance.handleListPaginationAction(this);}return false;"
                    >上一页</button>
                @endif
                @if ($page < $lastPage)
                    <button
                        type="button"
                        class="ai-product-list-btn"
                        data-page="{{ $page + 1 }}"
                        aria-label="下一页"
                        onclick="if(window.aiAgentDrawerInstance){window.aiAgentDrawerInstance.handleListPaginationAction(this);}return false;"
                    >下一页</button>
                @endif
            </div>
        @endif
    </div>
@else
    <div class="message-empty">未找到符合条件的商品</div>
@endif
