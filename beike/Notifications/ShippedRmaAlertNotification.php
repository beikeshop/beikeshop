<?php

/**
 * ShippedRmaAlertNotification.php
 */

namespace Beike\Notifications;

use Beike\Channels\BkMailChannel;
use Beike\Mail\AdminUserShippedRma;
use Beike\Models\Rma;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ShippedRmaAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private Rma $rma;

    public function __construct(Rma $rma)
    {
        $this->rma = $rma;
    }

    public function via($notifiable)
    {
        $drivers[]  = 'database';
        $mailEngine = system_setting('base.mail_engine');
        $mailAlert  = system_setting('base.mail_alert') ?? [];

        if ($mailEngine && in_array('return', $mailAlert)) {
            $drivers[] = BkMailChannel::class;
        }

        return $drivers;
    }

    public function toMail($notifiable)
    {
        return (new AdminUserShippedRma($this->rma))
            ->to(system_setting('base.email'));
    }

    public function toArray($notifiable)
    {
        return [];
    }

    public function toDatabase()
    {
        return [
            'rma' => $this->rma,
        ];
    }
}
