<?php

namespace Beike\Ai\Services\Memory;

/**
 * Token 计数器
 */
class TokenCounter
{
    public function count(string $text): int
    {
        if ($text === '') {
            return 0;
        }

        $chineseCount = preg_match_all('/[\x{4e00}-\x{9fff}]/u', $text) ?: 0;

        $nonChinese       = preg_replace('/[\x{4e00}-\x{9fff}]/u', '', $text);
        $englishWords     = preg_split('/\s+/', trim($nonChinese), -1, PREG_SPLIT_NO_EMPTY);
        $englishWordCount = is_countable($englishWords) ? count($englishWords) : 0;

        return (int) ceil($chineseCount / 1.5 + $englishWordCount * 1.3);
    }
}
