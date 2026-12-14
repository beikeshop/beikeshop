{{--
  Article Card Component for AI Chat
  用于在 AI 聊天中显示单个文章卡片

  Usage:
  @include('ai::admin.ai-chat.components.article-card', ['article' => $article])
--}}

@php
$article = $article ?? [];
$id = (int) ($article['id'] ?? 0);
$title = $article['title'] ?? '未命名文章';
$summary = $article['summary'] ?? '';
$content = $article['content'] ?? '';
$author = trim((string) ($article['author'] ?? ''));
$categoryName = trim((string) ($article['category_name'] ?? ''));
$views = (int) ($article['views'] ?? 0);
$active = (bool) ($article['active'] ?? true);
$updatedAt = trim((string) ($article['updated_at'] ?? ''));

$excerpt = trim(strip_tags((string) ($summary !== '' ? $summary : $content)));
if ($excerpt !== '') {
    $excerpt = \Illuminate\Support\Str::limit($excerpt, 150);
}

$metaItems = [];
if ($categoryName !== '') {
    $metaItems[] = $categoryName;
}
if ($author !== '') {
    $metaItems[] = $author;
}
if ($views > 0) {
    $metaItems[] = $views . ' 次浏览';
}
@endphp

<div class="ai-article-card" data-article-id="{{ $id }}">
    <div class="ai-article-card__main">
        @if ($id > 0)
        <span class="ai-article-card__id">#{{ $id }}</span>
        @endif

        <div class="ai-article-card__content">
            <div class="ai-article-card__head">
                <p class="ai-article-card__title-wrap">
                    <span class="ai-article-card__title">{{ $title }}</span>
                </p>

                @if (!$active)
                <span class="ai-article-card__status is-inactive">
                    <span class="ai-article-card__status-dot" aria-hidden="true"></span>
                    已禁用
                </span>
                @endif
            </div>

            @if ($excerpt !== '')
            <p class="ai-article-card__excerpt">{{ $excerpt }}</p>
            @endif

            @if (count($metaItems) > 0 || $updatedAt !== '')
            <div class="ai-article-card__meta">
                @foreach ($metaItems as $index => $item)
                    @if ($index > 0)
                    <span class="ai-article-card__meta-sep" aria-hidden="true">·</span>
                    @endif
                    <span class="ai-article-card__meta-item">{{ $item }}</span>
                @endforeach

                @if ($updatedAt !== '')
                    @if (count($metaItems) > 0)
                    <span class="ai-article-card__meta-sep" aria-hidden="true">·</span>
                    @endif
                    <span class="ai-article-card__date">{{ $updatedAt }}</span>
                @endif
            </div>
            @endif
        </div>
    </div>
</div>
