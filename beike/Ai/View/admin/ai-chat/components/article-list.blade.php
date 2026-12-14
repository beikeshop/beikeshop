{{--
  Article List Component for AI Chat
  用于在 AI 聊天中显示文章列表

  Usage:
  @include('ai::admin.ai-chat.components.article-list', ['articles' => $articles, 'total' => $total])
--}}

@php
$articles = $articles ?? [];
$total = $total ?? count($articles);
$page = $page ?? 1;
$perPage = $perPage ?? 10;
@endphp

@if (count($articles) > 0)
<div class="ai-article-list">
    <div class="ai-article-list-header">
        <span class="ai-article-list-title">文章列表</span>
        <span class="ai-article-list-count">共 {{ $total }} 篇文章</span>
    </div>

    <div class="ai-article-rows">
        @foreach ($articles as $article)
            @include('ai::admin.ai-chat.components.article-card', ['article' => $article])
        @endforeach
    </div>

    @if ($total > $perPage)
    <div class="ai-article-list-footer">
        <span class="ai-article-list-page">第 {{ $page }} 页</span>
        @if ($page > 1)
        <a href="#" role="button" class="ai-article-list-btn" data-page="{{ $page - 1 }}">上一页</a>
        @endif
        @if ($total > $page * $perPage)
        <a href="#" role="button" class="ai-article-list-btn" data-page="{{ $page + 1 }}">下一页</a>
        @endif
    </div>
    @endif
</div>
@else
<div class="ai-article-empty">
    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="currentColor" viewBox="0 0 16 16">
        <path d="M8 1a2 2 0 0 1 2 2v2H6V3a2 2 0 0 1 2-2zm3 4V3a3 3 0 0 0-6 0v2a.5.5 0 0 0-.5.5v8a.5.5 0 0 0 .5.5h7a.5.5 0 0 0 .5-.5v-8A.5.5 0 0 0 11 5h-1zM6 4h4v1H6V4z"/>
    </svg>
    <p>未找到符合条件的文章</p>
</div>
@endif
