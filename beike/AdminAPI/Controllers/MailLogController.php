<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Models\MailLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MailLogController
{
    public function index(Request $request)
    {
        $filters = $request->only(['status', 'mail_type', 'transport', 'recipient', 'start_date', 'end_date']);

        $mailLogs = MailLog::query()
            ->byStatus($filters['status'] ?? '')
            ->byMailType($filters['mail_type'] ?? '')
            ->byTransport($filters['transport'] ?? '')
            ->byRecipient($filters['recipient'] ?? '')
            ->byDateRange($filters['start_date'] ?? '', $filters['end_date'] ?? '')
            ->orderBy('id', 'desc')
            ->paginate((int) $request->get('per_page', 20));

        return hook_filter('admin_api.mail_log.index.data', [
            'mail_logs'          => $mailLogs,
            'filters'            => $filters,
            'status_options'     => MailLog::getStatusOptions(),
            'mail_type_options'  => MailLog::getMailTypeOptions(),
            'transport_options'  => MailLog::getTransportOptions(),
            'statistics_summary' => [
                'total'   => MailLog::count(),
                'sent'    => MailLog::where('status', MailLog::STATUS_SENT)->count(),
                'failed'  => MailLog::where('status', MailLog::STATUS_FAILED)->count(),
                'pending' => MailLog::where('status', MailLog::STATUS_PENDING)->count(),
            ],
        ]);
    }

    public function show(MailLog $mailLog)
    {
        return hook_filter('admin_api.mail_log.show.data', $mailLog);
    }

    public function destroy(Request $request): JsonResponse
    {
        $ids = (array) $request->input('ids', []);

        if (empty($ids)) {
            return json_fail(__('admin/mail_log.select_records_to_delete'));
        }

        try {
            MailLog::whereIn('id', $ids)->delete();

            return json_success(__('admin/mail_log.delete_success_message'));
        } catch (\Exception $e) {
            return json_fail(__('admin/mail_log.delete_failed_message', ['error' => $e->getMessage()]));
        }
    }

    public function batchAction(Request $request): JsonResponse
    {
        $action = $request->input('action');
        $ids    = (array) $request->input('ids', []);

        if (empty($ids)) {
            return json_fail(__('admin/mail_log.select_records_to_operate'));
        }

        try {
            switch ($action) {
                case 'delete':
                    MailLog::whereIn('id', $ids)->delete();

                    return json_success(__('admin/mail_log.batch_delete_success_message'));
                case 'mark_as_sent':
                    MailLog::whereIn('id', $ids)->update([
                        'status'  => MailLog::STATUS_SENT,
                        'sent_at' => now(),
                    ]);

                    return json_success(__('admin/mail_log.batch_mark_sent_success'));
                case 'mark_as_failed':
                    MailLog::whereIn('id', $ids)->update([
                        'status' => MailLog::STATUS_FAILED,
                    ]);

                    return json_success(__('admin/mail_log.batch_mark_failed_success'));
                default:
                    return json_fail(__('admin/mail_log.unsupported_operation'));
            }
        } catch (\Exception $e) {
            return json_fail(__('admin/mail_log.operation_failed_message', ['error' => $e->getMessage()]));
        }
    }

    public function cleanup(Request $request): JsonResponse
    {
        $days = (int) $request->input('days', 30);

        if ($days < 1) {
            return json_fail(__('admin/mail_log.days_must_greater_than_zero'));
        }

        try {
            $deletedCount = MailLog::where('created_at', '<', now()->subDays($days))->delete();

            return json_success(__('admin/mail_log.cleanup_success_message', ['count' => $deletedCount]));
        } catch (\Exception $e) {
            return json_fail(__('admin/mail_log.cleanup_failed_message', ['error' => $e->getMessage()]));
        }
    }

    public function statistics(Request $request): JsonResponse
    {
        try {
            $days      = (int) $request->input('days', 7);
            $startDate = now()->subDays($days)->startOfDay();

            $dailyStats = MailLog::where('created_at', '>=', $startDate)
                ->selectRaw('DATE(created_at) as date, status, COUNT(*) as count')
                ->groupBy('date', 'status')
                ->orderBy('date')
                ->get()
                ->groupBy('date');

            $typeStats = MailLog::where('created_at', '>=', $startDate)
                ->selectRaw('mail_type, COUNT(*) as count')
                ->groupBy('mail_type')
                ->orderBy('count', 'desc')
                ->get();

            return json_success(__('admin/mail_log.get_statistics_success'), [
                'daily_stats' => $dailyStats,
                'type_stats'  => $typeStats,
                'total_stats' => [
                    'total'   => MailLog::count(),
                    'sent'    => MailLog::where('status', MailLog::STATUS_SENT)->count(),
                    'failed'  => MailLog::where('status', MailLog::STATUS_FAILED)->count(),
                    'pending' => MailLog::where('status', MailLog::STATUS_PENDING)->count(),
                    'recent'  => MailLog::where('created_at', '>=', $startDate)->count(),
                ],
            ]);
        } catch (\Exception $e) {
            return json_fail(__('admin/mail_log.get_statistics_failed', ['error' => $e->getMessage()]));
        }
    }

    public function resend(MailLog $mailLog): JsonResponse
    {
        if ($mailLog->status === MailLog::STATUS_SENT) {
            return json_fail(__('admin/mail_log.mail_already_sent'));
        }

        return json_fail(__('admin/mail_log.resend_not_implemented_message'));
    }
}
