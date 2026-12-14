<?php

namespace Beike\Ai\Services\Rendering;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'div', 'span',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'img', 'a', 'strong', 'em', 'b', 'i', 'u',
        'blockquote', 'pre', 'code',
    ];

    private const ALLOWED_ATTRIBUTES = [
        'class', 'id', 'href', 'src', 'alt', 'title',
        'width', 'height', 'target', 'rel',
        'loading', 'style',
    ];

    public function sanitize(string $html): string
    {
        $html = $this->removeDangerousTags($html);
        $html = $this->removeDangerousAttributes($html);
        $html = $this->filterByWhitelist($html);
        $html = $this->addSafetyAttributes($html);

        return trim($html);
    }

    private function removeDangerousTags(string $html): string
    {
        return preg_replace(
            '/<\s*(script|iframe|object|embed|form|input|button|meta|link|style)[^>]*>.*?<\s*\/\s*\1\s*>|<\s*(script|iframe|object|embed|form|input|button|meta|link|style)[^>]*>/is',
            '',
            $html
        );
    }

    private function removeDangerousAttributes(string $html): string
    {
        $dangerousEvents = [
            'onclick', 'onload', 'onerror', 'onmouseover', 'onmouseout',
            'onkeydown', 'onkeyup', 'onkeypress', 'onfocus', 'onblur',
            'onchange', 'onsubmit', 'onreset', 'onselect', 'onabort',
            'ondblclick', 'onmousedown', 'onmouseup', 'onmousemove',
        ];

        foreach ($dangerousEvents as $event) {
            $html = preg_replace('/\s+' . $event . '\s*=\s*["\'][^"\']*["\']/i', '', $html);
        }

        $html = preg_replace('/\s+(href|src)\s*=\s*["\']javascript:[^"\']*["\']/i', '', $html);
        $html = preg_replace('/\s+src\s*=\s*["\']data:[^"\']*["\']/i', '', $html);

        return $html;
    }

    private function filterByWhitelist(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $this->walkDom($dom);

        $result = $dom->saveHTML($dom->documentElement);
        $result = preg_replace('/^<body[^>]*>|<\/body>$/i', '', $result ?? '');

        return html_entity_decode($result ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function walkDom(\DOMNode $node): void
    {
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            foreach ($node->childNodes as $child) {
                $this->walkDom($child);
            }

            return;
        }

        $tagName = strtolower($node->tagName);

        if (! in_array($tagName, self::ALLOWED_TAGS, true)) {
            $textNode = $node->ownerDocument->createTextNode($node->textContent);
            $node->parentNode->replaceChild($textNode, $node);

            return;
        }

        $attrsToRemove = [];
        foreach ($node->attributes as $attr) {
            $attrName = strtolower($attr->name);
            if (! in_array($attrName, self::ALLOWED_ATTRIBUTES, true)) {
                $attrsToRemove[] = $attr->name;
            }
        }

        foreach ($attrsToRemove as $attrName) {
            $node->removeAttribute($attrName);
        }

        foreach ($node->childNodes as $child) {
            $this->walkDom($child);
        }
    }

    private function addSafetyAttributes(string $html): string
    {
        $html = preg_replace(
            '/<a\s+([^>]*?)href\s*=/i',
            '<a rel="noopener noreferrer" target="_blank" $1href=',
            $html
        );

        $html = preg_replace(
            '/<img\s+([^>]*?)src\s*=/i',
            '<img loading="lazy" $1src=',
            $html
        );

        return $html;
    }

    public function sanitizeField(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $this->sanitize($value);
    }

    public function sanitizeFields(array $data, array $fields = ['description', 'content', 'html', 'body', 'text']): array
    {
        foreach ($fields as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = $this->sanitize($data[$field]);
            }
        }

        return $data;
    }
}
