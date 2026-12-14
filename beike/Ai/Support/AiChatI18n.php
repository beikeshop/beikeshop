<?php

namespace Beike\Ai\Support;

class AiChatI18n
{
    /**
     * Client-side UI strings for the AI chat widget (Alpine / JS).
     *
     * @return array<string, mixed>
     */
    public function forClient(): array
    {
        $ui = trans('admin.ai.ui');

        if (! is_array($ui)) {
            $ui = [];
        }

        /** @var array<string, mixed> $ui */
        return hook_filter('ai.ui.i18n', $ui);
    }
}
