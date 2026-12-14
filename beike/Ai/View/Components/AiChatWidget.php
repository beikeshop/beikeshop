<?php

namespace Beike\Ai\View\Components;

use Beike\Ai\Services\ConversionInsightService;
use Illuminate\View\Component;
use Illuminate\View\View;

class AiChatWidget extends Component
{
    public function __construct() {}

    public function render(): View
    {
        return view('ai::admin.ai-chat.widget', [
            'conversionInsight' => app(ConversionInsightService::class)->getWeeklyConversionInsight(),
        ]);
    }
}
