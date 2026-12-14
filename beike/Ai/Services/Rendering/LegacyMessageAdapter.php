<?php

namespace Beike\Ai\Services\Rendering;

class LegacyMessageAdapter
{
    private const TYPE_MAP = [
        'richtext' => 'card',
        'markdown' => 'text',
        'artifact' => 'card',
        'approval' => 'confirmation',
        'html'     => 'card',
    ];

    public function adapt(array $legacyData): Message
    {
        if (isset($legacyData['tool_meta'])) {
            return $this->adaptToolMeta($legacyData);
        }

        if (isset($legacyData['blocks'])) {
            return $this->adaptBlocks($legacyData);
        }

        if (isset($legacyData['type']) && isset($legacyData['content'])) {
            return $this->adaptMessageContent($legacyData);
        }

        if (isset($legacyData['_type'])) {
            return $this->adaptUnderscoreType($legacyData);
        }

        return Message::text(json_encode($legacyData));
    }

    private function adaptToolMeta(array $data): Message
    {
        $meta     = $data['tool_meta'];
        $type     = $this->mapLegacyType($meta['type'] ?? 'text');
        $message  = $meta['message'] ?? '';
        $toolData = $meta['data']   ?? [];

        $combinedData = array_merge(['message' => $message], $toolData);

        return new Message(
            type: $type,
            data: $combinedData,
            summary: $data['summary'] ?? null,
            meta: ['legacy' => 'tool_meta']
        );
    }

    private function adaptBlocks(array $data): Message
    {
        $blocks = $data['blocks'] ?? [];
        $html   = $this->renderBlocksToHtml($blocks);

        return new Message(
            type: 'card',
            data: ['html' => $html, 'message' => '渲染结果'],
            meta: ['legacy' => 'blocks']
        );
    }

    private function adaptMessageContent(array $data): Message
    {
        $type    = $this->mapLegacyType($data['type']);
        $content = $data['content'];

        $messageData = is_array($content) ? $content : ['message' => $content];

        return new Message(
            type: $type,
            data: $messageData,
            summary: $data['summary'] ?? null,
            meta: array_merge($data['meta'] ?? [], ['legacy' => 'message_content'])
        );
    }

    private function adaptUnderscoreType(array $data): Message
    {
        $type = $data['_type'];
        unset($data['_type']);

        return new Message(
            type: $type,
            data: $data,
            meta: ['legacy' => '_type']
        );
    }

    public function mapLegacyType(string $legacyType): string
    {
        return self::TYPE_MAP[$legacyType] ?? $legacyType;
    }

    private function renderBlocksToHtml(array $blocks): string
    {
        $html = '';

        foreach ($blocks as $block) {
            $html .= $this->renderBlock($block);
        }

        return $html;
    }

    private function renderBlock(array $block): string
    {
        $type = $block['type'] ?? 'text';

        return match ($type) {
            'artifact' => $this->renderArtifactBlock($block),
            'table'    => $this->renderTableBlock($block),
            'approval' => '<div class="approval-block"><p>' . e($block['message'] ?? '') . '</p></div>',
            'actions'  => $this->renderActionsBlock($block),
            'text'     => '<p>' . e($block['text'] ?? '') . '</p>',
            default    => '',
        };
    }

    private function renderArtifactBlock(array $block): string
    {
        $title = $block['title'] ?? '';
        $data  = $block['data']   ?? [];

        $html = '<div class="artifact-block">';

        if ($title) {
            $html .= '<h3>' . e($title) . '</h3>';
        }

        foreach ($data as $key => $value) {
            if ($key === 'html' && is_string($value)) {
                $html .= $value;
            } else {
                $html .= '<p><strong>' . e((string) $key) . ':</strong> ' . e((string) $value) . '</p>';
            }
        }

        $html .= '</div>';

        return $html;
    }

    private function renderTableBlock(array $block): string
    {
        $columns = $block['columns'] ?? [];
        $rows    = $block['rows']       ?? [];

        if (empty($rows)) {
            return '<div class="empty-table">暂无数据</div>';
        }

        $html = '<table class="legacy-table"><thead><tr>';

        foreach ($columns as $col) {
            $label = is_array($col) ? ($col['label'] ?? $col['key'] ?? '') : $col;
            $html .= '<th>' . e($label) . '</th>';
        }

        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($columns as $col) {
                $key   = is_array($col) ? ($col['key'] ?? '') : $col;
                $value = $row[$key] ?? '';
                $html .= '<td>' . e((string) $value) . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        return $html;
    }

    private function renderActionsBlock(array $block): string
    {
        $items = $block['items'] ?? [];

        if (empty($items)) {
            return '';
        }

        $html = '<div class="actions-block">';

        foreach ($items as $item) {
            $label = $item['label'] ?? '操作';
            $key   = $item['key']     ?? '';
            $style = ($key === 'confirm') ? 'primary' : 'default';
            $html .= '<button class="btn btn-' . $style . '">' . e($label) . '</button>';
        }

        $html .= '</div>';

        return $html;
    }
}
