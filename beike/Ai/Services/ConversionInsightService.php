<?php

namespace Beike\Ai\Services;

use Beike\Admin\Services\DashboardService;

class ConversionInsightService
{
    public function __construct(protected DashboardService $dashboardService) {}

    public function getWeeklyConversionInsight(): array
    {
        try {
            $stats = $this->dashboardService->getBasicStats('week');
        } catch (\Throwable) {
            return [
                'prefix'    => trans('admin.ai.ui.insight.unavailable'),
                'highlight' => '',
                'suffix'    => '',
            ];
        }

        $conversion   = $stats['conversion']['visitor-to-purchase'] ?? [];
        $currentRate  = (float) ($conversion['rate'] ?? 0);
        $previousRate = (float) ($conversion['previous_rate'] ?? 0);

        if ($currentRate <= 0 && $previousRate <= 0) {
            return [
                'prefix'    => trans('admin.ai.ui.insight.no_data'),
                'highlight' => '',
                'suffix'    => '',
            ];
        }

        if ($previousRate <= 0) {
            return [
                'prefix'    => trans('admin.ai.ui.insight.rate_prefix'),
                'highlight' => $this->formatPercentage($currentRate),
                'suffix'    => trans('admin.ai.ui.insight.no_previous'),
            ];
        }

        $relativeChange = round((($currentRate - $previousRate) / $previousRate) * 100, 1);

        if ($relativeChange === 0.0) {
            return [
                'prefix'    => trans('admin.ai.ui.insight.flat_prefix'),
                'highlight' => $this->formatPercentage($currentRate),
                'suffix'    => trans('admin.ai.ui.insight.flat_suffix'),
            ];
        }

        if ($relativeChange > 0) {
            return [
                'prefix'    => trans('admin.ai.ui.insight.up_prefix'),
                'highlight' => $this->formatPercentage($relativeChange),
                'suffix'    => trans('admin.ai.ui.insight.up_suffix'),
            ];
        }

        return [
            'prefix'    => trans('admin.ai.ui.insight.down_prefix'),
            'highlight' => $this->formatPercentage(abs($relativeChange)),
            'suffix'    => trans('admin.ai.ui.insight.down_suffix'),
        ];
    }

    protected function formatPercentage(float $value): string
    {
        if ((float) ((int) $value) === $value) {
            return (string) ((int) $value) . '%';
        }

        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.') . '%';
    }
}
